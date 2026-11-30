import ApexCharts from 'apexcharts-clevision';
import { Modal } from 'bootstrap';
const csrf = document.querySelector('meta[name="csrf-token"]').content;
let chartMeta = null;

document.addEventListener('click', function (e) {
  const btn = e.target.closest('.btn-ver-avance');
  if (!btn) {
    return;
  }

  const avancesUrl = btn.dataset.avancesUrl;
  const nombre = btn.dataset.metaNombre;

  document.getElementById('modalVerAvanceTitulo').textContent = nombre;
  document.getElementById('modalVerAvanceSubtitulo').textContent = '';
  document.getElementById('verAvanceSkeleton').classList.remove('d-none');
  document.getElementById('verAvanceContenido').classList.add('d-none');
  document.getElementById('verAvanceSinDatos').classList.add('d-none');
  document.getElementById('verAvanceGrafico').innerHTML = '';
  document.getElementById('verAvanceTabla').innerHTML = '';

  if (chartMeta) {
    chartMeta.destroy();
    chartMeta = null;
  }

  Modal.getOrCreateInstance(document.getElementById('modalVerAvanceMeta')).show();

  cargarAvancesMeta(avancesUrl, nombre);
});

function cargarAvancesMeta(avancesUrl, nombre) {
  fetch(avancesUrl, {
    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }
  })
    .then(r => {
      if (!r.ok) throw new Error('No se pudo cargar la meta.');
      return r.json();
    })
    .then(data => renderizarMeta(data, nombre))
    .catch(() => {
      document.getElementById('verAvanceSkeleton').innerHTML =
        '<p class="text-danger">Error al cargar. Intenta de nuevo.</p>';
    });
}

function renderizarMeta(data, nombre) {
  document.getElementById('verAvanceSkeleton').classList.add('d-none');
  document.getElementById('verAvanceContenido').classList.remove('d-none');

  // Recopilar períodos únicos de todos los hábitos
  const periodosSet = new Set();
  data.habitos.forEach(h => h.avances.forEach(a => periodosSet.add(a.periodo_inicio)));
  const periodos = [...periodosSet].sort();

  if (periodos.length === 0) {
    document.getElementById('verAvanceSinDatos').classList.remove('d-none');
    return;
  }

  // Subtítulo con rango de fechas
  const fechaInicio = new Date(periodos[0] + 'T00:00:00').toLocaleDateString('es-CO', {
    day: '2-digit',
    month: 'short',
    year: 'numeric'
  });
  const fechaFin = new Date(periodos[periodos.length - 1] + 'T00:00:00').toLocaleDateString('es-CO', {
    day: '2-digit',
    month: 'short',
    year: 'numeric'
  });
  document.getElementById('modalVerAvanceSubtitulo').textContent =
    periodos.length === 1 ? `${periodos.length} período registrado` : `${fechaInicio} → ${fechaFin}`;

  // Series: un hábito = una línea
  const series = data.habitos
    .filter(h => h.avances.length > 0) // Solo hábitos con al menos un avance
    .map(h => ({
      name: escaparNombreHabito(h.nombre),
      data: periodos.map(p => {
        const a = h.avances.find(av => av.periodo_inicio === p);
        return a !== undefined ? a.puntaje : null;
      })
    }));

  const categorias = periodos.map(p =>
    new Date(p + 'T00:00:00').toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: '2-digit' })
  );

  chartMeta = new ApexCharts(document.getElementById('verAvanceGrafico'), {
    series: series,
    chart: {
      type: 'line',
      height: periodos.length === 1 ? 200 : 280,
      toolbar: { show: false },
      zoom: { enabled: false },
      animations: { enabled: true, speed: 400 }
    },
    stroke: { curve: 'smooth', width: 2.5 },
    markers: { size: 5, hover: { size: 7 } },
    xaxis: {
      categories: categorias,
      labels: { style: { fontSize: '12px' } }
    },
    yaxis: {
      min: 0,
      max: 10,
      tickAmount: 5,
      labels: { formatter: val => val.toFixed(0) }
    },
    legend: { position: 'bottom', fontSize: '12px', offsetY: 4 },
    tooltip: {
      y: { formatter: val => (val !== null ? val + ' / 10' : 'Sin dato') }
    },
    grid: { borderColor: '#f0f0f0' },
    noData: { text: 'Sin datos aún' }
  });
  chartMeta.render();

  // Tabla resumen debajo del gráfico
  let tabla = '<div class="table-responsive"><table class="table table-sm table-bordered mb-0">';
  tabla += '<thead class="table-light"><tr><th>Hábito</th>';
  periodos.forEach(p => {
    const f = new Date(p + 'T00:00:00').toLocaleDateString('es-CO', { day: '2-digit', month: 'short' });
    tabla += `<th class="text-center">${f}</th>`;
  });
  tabla += '</tr></thead><tbody>';

  data.habitos.forEach(h => {
    tabla += `<tr><td style="font-size:0.85rem">${escaparNombreHabito(h.nombre)}</td>`;
    periodos.forEach(p => {
      const a = h.avances.find(av => av.periodo_inicio === p);
      tabla += `<td class="text-center fw-semibold">${a !== undefined ? a.puntaje : '<span class="text-muted">—</span>'}</td>`;
    });
    tabla += '</tr>';
  });

  tabla += '</tbody></table></div>';
  document.getElementById('verAvanceTabla').innerHTML = tabla;
}

function escaparNombreHabito(nombre) {
  const texto = document.createElement('span');
  texto.textContent = nombre;
  return texto.innerHTML;
}
