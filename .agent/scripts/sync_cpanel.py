#!/usr/bin/env python3
"""
Sincronizador de Bajo Consumo de Tokens entre Local (REDIL-CLOUD) y cPanel compartido.
Calcula hashes SHA-256 remotos y locales en 1 sola llamada SSH, filtra diferencias de solo espacios/Pint,
y reporta o transfiere únicamente los archivos con cambios reales sin imprimir ruido al contexto del agente.

Modos de uso:
  python3 .agent/scripts/sync_cpanel.py --status
  python3 .agent/scripts/sync_cpanel.py --diff ruta/relativa/Archivo.php
  python3 .agent/scripts/sync_cpanel.py --pull [ruta1 ruta2 ...]
  python3 .agent/scripts/sync_cpanel.py --push [ruta1 ruta2 ...]
"""
import argparse
import base64
import hashlib
import io
import json
import os
import re
import shutil
import subprocess
import sys
import tarfile
import tempfile
from datetime import datetime
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
SFTP_CONFIG = ROOT / ".vscode/sftp.json"
SCAN_DIRS = ("app", "config", "database", "resources", "routes")
EXCLUDE_PATTERNS = (
    ".DS_Store",
    "node_modules/",
    "vendor/",
    "storage/",
    ".git/",
    ".vscode/",
)


def load_sftp_config() -> dict:
    if not SFTP_CONFIG.is_file():
        raise RuntimeError(f"No se encontró {SFTP_CONFIG}")
    return json.loads(SFTP_CONFIG.read_text(encoding="utf-8"))


def normalize_ws(data: bytes) -> bytes:
    return re.sub(rb"\s+", b" ", data.strip())


def local_manifest() -> dict[str, tuple[str, str]]:
    """Retorna {rel_path: (sha256_exacto, sha256_sin_espacios)}."""
    out: dict[str, tuple[str, str]] = {}
    for d in SCAN_DIRS:
        base = ROOT / d
        if not base.is_dir():
            continue
        for fp in base.rglob("*"):
            if not fp.is_file():
                continue
            rel = fp.relative_to(ROOT).as_posix()
            if fp.name.startswith("._") or any(p in rel for p in EXCLUDE_PATTERNS):
                continue
            raw = fp.read_bytes()
            out[rel] = (
                hashlib.sha256(raw).hexdigest(),
                hashlib.sha256(normalize_ws(raw)).hexdigest(),
            )
    return out


def run_ssh(cfg: dict, remote_py: str, stdin_bytes: bytes = b"") -> bytes:
    askpass_fd, askpass_path = tempfile.mkstemp(prefix="redil_askpass_", suffix=".py")
    os.close(askpass_fd)
    Path(askpass_path).write_text(
        f'#!/usr/bin/env python3\nimport json\nprint(json.load(open({str(SFTP_CONFIG)!r}))["password"])\n',
        encoding="utf-8",
    )
    os.chmod(askpass_path, 0o700)
    env = dict(
        os.environ,
        SSH_ASKPASS=askpass_path,
        SSH_ASKPASS_REQUIRE="force",
        DISPLAY="redil:0",
    )
    encoded_py = base64.b64encode(remote_py.encode("utf-8")).decode("ascii")
    remote_cmd = f"python3 -c \"import base64; exec(base64.b64decode('{encoded_py}').decode('utf-8'))\""
    try:
        cmd = [
            "ssh",
            "-p",
            str(cfg.get("port", 22)),
            "-o",
            "ConnectTimeout=12",
            "-o",
            "StrictHostKeyChecking=accept-new",
            f"{cfg['username']}@{cfg['host']}",
            remote_cmd,
        ]
        res = subprocess.run(cmd, input=stdin_bytes, env=env, capture_output=True)
        if res.returncode != 0:
            raise RuntimeError(f"Error SSH ({res.returncode}): {res.stderr.decode('utf-8', 'ignore')}")
        return res.stdout
    finally:
        Path(askpass_path).unlink(missing_ok=True)


def remote_manifest(cfg: dict) -> dict[str, tuple[str, str, int]]:
    remote_root = cfg["remotePath"]
    code = f"""
import hashlib, json, re
from pathlib import Path
root = Path({remote_root!r})
dirs = {list(SCAN_DIRS)!r}
excl = {list(EXCLUDE_PATTERNS)!r}
out = {{}}
for d in dirs:
    b = root / d
    if not b.is_dir(): continue
    for fp in b.rglob('*'):
        if not fp.is_file(): continue
        rel = fp.relative_to(root).as_posix()
        if fp.name.startswith('._') or any(p in rel for p in excl): continue
        raw = fp.read_bytes()
        norm = re.sub(rb'\\s+', b' ', raw.strip())
        out[rel] = [hashlib.sha256(raw).hexdigest(), hashlib.sha256(norm).hexdigest(), int(fp.stat().st_mtime)]
print(json.dumps(out))
"""
    raw = run_ssh(cfg, code.strip())
    data = json.loads(raw.decode("utf-8"))
    return {k: (v[0], v[1], v[2]) for k, v in data.items()}


def compute_delta(cfg: dict) -> dict:
    loc = local_manifest()
    rem = remote_manifest(cfg)
    all_keys = sorted(set(loc) | set(rem))
    only_local, only_cpanel, modified_real, modified_ws_only = [], [], [], []
    for k in all_keys:
        if k not in rem:
            only_local.append(k)
        elif k not in loc:
            only_cpanel.append(k)
        else:
            l_exact, l_norm = loc[k]
            r_exact, r_norm, _ = rem[k]
            if l_exact == r_exact:
                continue
            elif l_norm == r_norm:
                modified_ws_only.append(k)
            else:
                modified_real.append(k)
    return {
        "only_local": only_local,
        "only_cpanel": only_cpanel,
        "modified_real": modified_real,
        "modified_ws_only_count": len(modified_ws_only),
    }


def cmd_status(cfg: dict) -> None:
    delta = compute_delta(cfg)
    print(json.dumps(delta, indent=2, ensure_ascii=False))


def cmd_diff(cfg: dict, rel_path: str) -> None:
    remote_root = cfg["remotePath"]
    code = f"import pathlib, sys\nsys.stdout.buffer.write((pathlib.Path({remote_root!r}) / {rel_path!r}).read_bytes())"
    rem_bytes = run_ssh(cfg, code)
    with tempfile.NamedTemporaryFile(mode="wb", suffix="_cpanel", delete=False) as tf:
        tf.write(rem_bytes)
        tmp_name = tf.name
    try:
        res = subprocess.run(
            ["git", "diff", "--no-index", "-w", "-U3", "--", tmp_name, str(ROOT / rel_path)],
            capture_output=True,
            text=True,
        )
        print(res.stdout or "Sin diferencias funcionales (solo espacios/formato).")
    finally:
        Path(tmp_name).unlink(missing_ok=True)


def cmd_pull(cfg: dict, paths: list[str], backup_dir: Path) -> None:
    if not paths:
        raise RuntimeError("Debes indicar al menos una ruta relativa para --pull.")
    remote_root = cfg["remotePath"]
    backup_dir.mkdir(parents=True, exist_ok=True)
    manifest = {"backed_up": [], "verified": [], "php_lint_errors": []}

    # 1. Respaldar archivos locales que serán sobrescritos
    for rel in paths:
        src = ROOT / rel
        if src.is_file():
            dst = backup_dir / rel
            dst.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(src, dst)
            manifest["backed_up"].append(rel)

    # 2. Empaquetar en cPanel en un tar.gz binario via stdout y obtener hashes remotos
    code = f"""
import hashlib, io, json, sys, tarfile
from pathlib import Path
root = Path({remote_root!r})
paths = {paths!r}
buf = io.BytesIO()
hashes = {{}}
with tarfile.open(fileobj=buf, mode='w:gz') as tf:
    for rel in paths:
        fp = root / rel
        if fp.is_file():
            raw = fp.read_bytes()
            hashes[rel] = hashlib.sha256(raw).hexdigest()
            tf.add(fp, arcname=rel)
sys.stdout.buffer.write(json.dumps(hashes).encode('utf-8') + b'\\n---TARGZ---\\n' + buf.getvalue())
"""
    raw_out = run_ssh(cfg, code.strip())
    header, sep, tar_bytes = raw_out.partition(b"\n---TARGZ---\n")
    if not sep:
        raise RuntimeError("Formato inválido en respuesta tar.gz desde cPanel")
    remote_hashes = json.loads(header.decode("utf-8"))

    with tarfile.open(fileobj=io.BytesIO(tar_bytes), mode="r:gz") as tf:
        for member in tf.getmembers():
            if not member.isfile():
                continue
            rel = member.name.lstrip("./")
            target = (ROOT / rel).resolve()
            if not str(target).startswith(str(ROOT.resolve()) + os.sep):
                raise RuntimeError(f"Ruta fuera del workspace: {rel}")
            target.parent.mkdir(parents=True, exist_ok=True)
            extracted = tf.extractfile(member)
            data = extracted.read() if extracted else b""
            target.write_bytes(data)
            sha = hashlib.sha256(data).hexdigest()
            if remote_hashes.get(rel) != sha:
                raise RuntimeError(f"Checksum SHA-256 no coincide en {rel}")
            manifest["verified"].append(rel)

            if rel.endswith(".php"):
                php_bin = shutil.which("php") or "/opt/homebrew/opt/php@8.2/bin/php"
                lint = subprocess.run([php_bin, "-l", str(target)], capture_output=True, text=True)
                if lint.returncode != 0:
                    manifest["php_lint_errors"].append({"path": rel, "error": lint.stdout + lint.stderr})

    (backup_dir / "manifest.json").write_text(json.dumps(manifest, indent=2, ensure_ascii=False), encoding="utf-8")
    print(json.dumps({"pulled": len(manifest["verified"]), "backed_up": len(manifest["backed_up"]), "php_lint_errors": manifest["php_lint_errors"], "backup_dir": str(backup_dir)}, indent=2, ensure_ascii=False))


def cmd_analyze(cfg: dict) -> None:
    """Clasifica modified_real y only_cpanel usando mtime remoto y comparacion contra git HEAD."""
    loc = local_manifest()
    rem = remote_manifest(cfg)

    dirty_set = set()
    st_lines = subprocess.run(["git", "status", "--porcelain"], cwd=ROOT, capture_output=True, text=True, check=True).stdout.splitlines()
    for line in st_lines:
        if len(line) > 3:
            p = line[3:].strip().strip('"')
            if " -> " in p:
                p = p.split(" -> ", 1)[1]
            dirty_set.add(p)

    only_cpanel = sorted(k for k in rem if k not in loc)
    modified_real = sorted(k for k in set(loc) & set(rem) if loc[k][1] != rem[k][1])

    # Descargar en 1 solo tar.gz temporal los archivos de modified_real para comparar contra HEAD y Local sin contaminar workspace
    remote_root = cfg["remotePath"]
    code = f"""
import io, sys, tarfile
from pathlib import Path
root = Path({remote_root!r})
buf = io.BytesIO()
with tarfile.open(fileobj=buf, mode='w:gz') as tf:
    for rel in {modified_real!r}:
        fp = root / rel
        if fp.is_file():
            tf.add(fp, arcname=rel)
sys.stdout.buffer.write(buf.getvalue())
"""
    tar_bytes = run_ssh(cfg, code.strip())
    rem_contents: dict[str, bytes] = {}
    with tarfile.open(fileobj=io.BytesIO(tar_bytes), mode="r:gz") as tf:
        for member in tf.getmembers():
            if member.isfile():
                ex = tf.extractfile(member)
                rem_contents[member.name.lstrip("./")] = ex.read() if ex else b""

    report_only_cpanel = [
        {"path": k, "cpanel_mtime": datetime.fromtimestamp(rem[k][2]).strftime("%Y-%m-%d %H:%M:%S")}
        for k in only_cpanel
    ]
    report_modified = []
    for k in modified_real:
        rem_raw = rem_contents.get(k, b"")
        rem_norm = hashlib.sha256(normalize_ws(rem_raw)).hexdigest()
        head_proc = subprocess.run(["git", "show", f"HEAD:{k}"], cwd=ROOT, capture_output=True)
        head_norm = hashlib.sha256(normalize_ws(head_proc.stdout)).hexdigest() if head_proc.returncode == 0 else None
        local_mtime = int((ROOT / k).stat().st_mtime)
        report_modified.append(
            {
                "path": k,
                "dirty_local": k in dirty_set,
                "cpanel_equals_head": (head_norm is not None and rem_norm == head_norm),
                "cpanel_mtime": datetime.fromtimestamp(rem[k][2]).strftime("%Y-%m-%d %H:%M:%S"),
                "local_mtime": datetime.fromtimestamp(local_mtime).strftime("%Y-%m-%d %H:%M:%S"),
            }
        )

    print(
        json.dumps(
            {
                "only_cpanel": report_only_cpanel,
                "modified_real": report_modified,
            },
            indent=2,
            ensure_ascii=False,
        )
    )


def cmd_push(cfg: dict, paths: list[str], backup_dir: str | None = None) -> None:
    """Sube rutas relativas puntuales (o desde archivo con @ruta) a cPanel con respaldo remoto previo, verificacion SHA-256 y php -l."""
    expanded: list[str] = []
    for item in paths:
        if item.startswith("@"):
            list_file = Path(item[1:])
            expanded.extend(line.strip() for line in list_file.read_text(encoding="utf-8").splitlines() if line.strip())
        else:
            expanded.append(item)

    clean_paths: list[str] = []
    for rel in expanded:
        rel_norm = rel.strip().lstrip("./")
        if not rel_norm:
            continue
        fp = (ROOT / rel_norm).resolve()
        if not str(fp).startswith(str(ROOT.resolve()) + os.sep) or not fp.is_file():
            raise RuntimeError(f"Ruta local inválida o inexistente: {rel}")
        if fp.name.startswith("._") or fp.name == ".DS_Store" or fp.name.startswith(".env"):
            raise RuntimeError(f"Archivo excluido por seguridad: {rel}")
        clean_paths.append(rel_norm)

    if not clean_paths:
        raise RuntimeError("Debes indicar al menos una ruta relativa válida para --push.")

    buf = io.BytesIO()
    local_hashes: dict[str, str] = {}
    with tarfile.open(fileobj=buf, mode="w:gz") as tf:
        for rel in clean_paths:
            fp = ROOT / rel
            raw = fp.read_bytes()
            local_hashes[rel] = hashlib.sha256(raw).hexdigest()
            tf.add(fp, arcname=rel)

    remote_root = cfg["remotePath"]
    remote_backup = backup_dir or f"/home/{cfg['username']}/backups/cpanel-push-{datetime.now().strftime('%Y%m%d-%H%M%S')}"
    code = f"""
import hashlib, io, json, os, shutil, subprocess, sys, tarfile
from pathlib import Path

root = Path({remote_root!r}).resolve()
backup_root = Path({remote_backup!r})
expected = {local_hashes!r}
backup_root.mkdir(parents=True, exist_ok=True)
tar_bytes = sys.stdin.buffer.read()

manifest = {{"backed_up": [], "verified": [], "php_lint_errors": [], "backup_dir": str(backup_root)}}
php_bin = shutil.which("php") or "/usr/local/bin/php"

with tarfile.open(fileobj=io.BytesIO(tar_bytes), mode="r:gz") as tf:
    for member in tf.getmembers():
        if not member.isfile():
            continue
        rel = member.name.lstrip("./")
        target = (root / rel).resolve()
        if not str(target).startswith(str(root) + os.sep):
            raise RuntimeError(f"Ruta fuera de remotePath: {{rel}}")
        if target.is_file():
            bdest = backup_root / rel
            bdest.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(str(target), str(bdest))
            manifest["backed_up"].append(rel)
        target.parent.mkdir(parents=True, exist_ok=True)
        extracted = tf.extractfile(member)
        data = extracted.read() if extracted else b""
        target.write_bytes(data)
        sha = hashlib.sha256(data).hexdigest()
        if expected.get(rel) != sha:
            raise RuntimeError(f"Checksum SHA-256 no coincide en cPanel: {{rel}}")
        manifest["verified"].append(rel)
        if rel.endswith(".php") and Path(php_bin).exists():
            lint = subprocess.run([php_bin, "-l", str(target)], stdout=subprocess.PIPE, stderr=subprocess.PIPE, universal_newlines=True)
            if lint.returncode != 0:
                manifest["php_lint_errors"].append({{"path": rel, "error": lint.stdout + lint.stderr}})

(backup_root / "manifest.json").write_text(json.dumps(manifest, indent=2, ensure_ascii=False), encoding="utf-8")
print(json.dumps({{
    "pushed": len(manifest["verified"]),
    "backed_up": len(manifest["backed_up"]),
    "php_lint_errors": manifest["php_lint_errors"],
    "backup_dir": str(backup_root),
}}, indent=2, ensure_ascii=False))
"""
    out = run_ssh(cfg, code.strip(), stdin_bytes=buf.getvalue())
    print(out.decode("utf-8", "replace"))


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--status", action="store_true", help="Muestra resumen compacto JSON de diferencias reales")
    parser.add_argument("--analyze", action="store_true", help="Clasifica diferencias reales por dirty_local, git HEAD y mtime")
    parser.add_argument("--diff", metavar="PATH", help="Muestra diff -w -U3 puntual de un archivo entre cPanel y Local")
    parser.add_argument("--pull", nargs="+", metavar="PATH", help="Descarga de cPanel las rutas indicadas con respaldo previo y validación")
    parser.add_argument("--push", nargs="+", metavar="PATH", help="Sube a cPanel las rutas indicadas con respaldo remoto previo y validación")
    parser.add_argument("--backup-dir", default=None, help="Carpeta para respaldo previo en --pull o --push")
    args = parser.parse_args()
    cfg = load_sftp_config()
    if args.status:
        cmd_status(cfg)
    elif args.analyze:
        cmd_analyze(cfg)
    elif args.diff:
        cmd_diff(cfg, args.diff)
    elif args.pull:
        bdir = Path(args.backup_dir) if args.backup_dir else (ROOT / "storage/app/private/respaldos-locales" / f"cpanel-pull-{datetime.now().strftime('%Y%m%d-%H%M%S')}")
        cmd_pull(cfg, args.pull, bdir)
    elif args.push:
        cmd_push(cfg, args.push, args.backup_dir)
    else:
        parser.print_help()


if __name__ == "__main__":
    main()
