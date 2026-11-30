<div class="modal fade" id="modalRecorte" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header pb-4">
        <h5 class="modal-title" id="modalRecorteTitle">Recortar imagen</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0">
        <div class="img-container">
          <img src="" id="croppingImage" alt="Imagen para recortar">
        </div>
      </div>
      <div class="modal-footer pt-5">
        <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary crop-btn rounded-pill">Recortar</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var croppingImage = document.getElementById('croppingImage');
  var cropBtn = document.querySelector('.crop-btn');
  var modalRecorteEl = document.getElementById('modalRecorte');
  var modalRecorteTitle = document.getElementById('modalRecorteTitle');
  var cropper = null;
  var currentTarget = null;

  var targetsConfig = {
    imagen: {
      upload: document.getElementById('imagen'),
      hidden: document.getElementById('imagen_recortada'),
      info: document.getElementById('info-imagen-actual'),
      contenedor: document.getElementById('contenedor-input-imagen'),
      preview: document.getElementById('preview-imagen'),
      label: document.getElementById('label-imagen'),
      nombre: document.getElementById('nombre-imagen'),
      titulo: 'Recortar Icono (100x100 px)',
      aspect: 1,
      width: 100,
      height: 100,
      archivoNombre: ''
    },
    portada: {
      upload: document.getElementById('portada'),
      hidden: document.getElementById('portada_recortada'),
      info: document.getElementById('info-portada-actual'),
      contenedor: document.getElementById('contenedor-input-portada'),
      preview: document.getElementById('preview-portada'),
      label: document.getElementById('label-portada'),
      nombre: document.getElementById('nombre-portada'),
      titulo: 'Recortar Portada (1700x400 px)',
      aspect: 1700 / 400,
      width: 1700,
      height: 400,
      archivoNombre: ''
    },
    geo_icono: {
      upload: document.getElementById('geo_icono'),
      hidden: document.getElementById('geo_icono_recortado'),
      info: document.getElementById('info-geo-icono-actual'),
      contenedor: document.getElementById('contenedor-input-geo-icono'),
      preview: document.getElementById('preview-geo-icono'),
      label: document.getElementById('label-geo-icono'),
      nombre: document.getElementById('nombre-geo-icono'),
      titulo: 'Recortar Icono del mapa (41x55 px)',
      aspect: 41 / 55,
      width: 41,
      height: 55,
      archivoNombre: ''
    }
  };

  function handleFileSelect(e, targetKey) {
    var cfg = targetsConfig[targetKey];
    if (!cfg || !e.target.files.length) {
      return;
    }

    var file = e.target.files[0];
    var fileType = file.type;

    if (fileType === 'image/gif' || fileType === 'image/jpeg' || fileType === 'image/png' || fileType === 'image/webp') {
      cfg.archivoNombre = file.name;
      var reader = new FileReader();
      reader.onload = function (ev) {
        croppingImage.src = ev.target.result;
        if (cropper) {
          cropper.destroy();
          cropper = null;
        }
        currentTarget = targetKey;
        modalRecorteTitle.innerText = cfg.titulo;
        var modalRecorte = bootstrap.Modal.getOrCreateInstance(modalRecorteEl);
        modalRecorte.show();
      };
      reader.readAsDataURL(file);
    } else {
      cfg.upload.value = '';
      Swal.fire('Error', 'Formato de archivo no soportado', 'error');
    }
  }

  Object.keys(targetsConfig).forEach(function (key) {
    var cfg = targetsConfig[key];
    if (cfg.upload) {
      cfg.upload.addEventListener('change', function (e) {
        handleFileSelect(e, key);
      });
    }
  });

  document.querySelectorAll('.btn-reemplazar-cropper').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetKey = this.getAttribute('data-target');
      var cfg = targetsConfig[targetKey];
      if (!cfg) {
        return;
      }

      if (cfg.info) {
        cfg.info.classList.add('d-none');
      }
      if (cfg.contenedor) {
        cfg.contenedor.classList.remove('d-none');
      }
      if (cfg.upload) {
        cfg.upload.value = '';
      }
      if (cfg.hidden) {
        cfg.hidden.value = '';
      }
    });
  });

  modalRecorteEl.addEventListener('shown.bs.modal', function () {
    var cfg = targetsConfig[currentTarget];
    if (!cfg) {
      return;
    }

    cropper = new Cropper(croppingImage, {
      zoomable: false,
      viewMode: 1,
      aspectRatio: cfg.aspect,
      autoCropArea: 1,
      responsive: true,
      restore: false,
      checkCrossOrigin: false,
    });
  });

  modalRecorteEl.addEventListener('hidden.bs.modal', function () {
    if (cropper) {
      cropper.destroy();
      cropper = null;
    }

    var cfg = targetsConfig[currentTarget];
    if (cfg && cfg.hidden && cfg.hidden.value === '' && cfg.upload) {
      cfg.upload.value = '';
    }
  });

  cropBtn.addEventListener('click', function () {
    if (!cropper || !currentTarget) {
      return;
    }

    var cfg = targetsConfig[currentTarget];
    var canvas = cropper.getCroppedCanvas({
      width: cfg.width,
      height: cfg.height,
    });

    var imgSrc = canvas.toDataURL('image/png');

    if (cfg.hidden) {
      cfg.hidden.value = imgSrc;
    }
    if (cfg.preview) {
      cfg.preview.src = imgSrc;
    }
    if (cfg.label) {
      cfg.label.innerText = 'Imagen recortada (lista para guardar)';
    }
    if (cfg.nombre) {
      cfg.nombre.innerText = cfg.archivoNombre || 'imagen-recortada.png';
    }
    if (cfg.info) {
      cfg.info.classList.remove('d-none');
    }
    if (cfg.contenedor) {
      cfg.contenedor.classList.add('d-none');
    }

    Swal.fire({
      position: 'top-end',
      icon: 'success',
      title: 'Imagen recortada',
      showConfirmButton: false,
      timer: 1500
    });

    var modalRecorte = bootstrap.Modal.getInstance(modalRecorteEl);
    modalRecorte.hide();
  });
});
</script>
