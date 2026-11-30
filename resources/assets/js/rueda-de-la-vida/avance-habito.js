import ApexCharts from 'apexcharts-clevision';
import { Modal } from 'bootstrap';
const csrf = document.querySelector('meta[name="csrf-token"]').content;
let avancesUrl = null;
let guardarUrl = null;
let chartHabito = null;

document.addEventListener('click', function (e) {
  const btn = e.target.closest('.btn-registrar-avance');
  if (!btn) {
    return;
  }

  avancesUrl = btn.dataset.avancesUrl;
  guardarUrl = btn.dataset.guardarUrl;
  const nombre = btn.dataset.habitoNombre;

  document.getElementById('modalHabitoTitulo').textContent = nombre;
  document.getElementById('modalHabitoSubtitulo').textContent = '';
  document.getElementById('habitoSkeleton').classList.remove('d-none');
  document.getElementById('habitoContenido').classList.add('d-none');
  document.getElementById('habitoAvisoRegistrado').classList.add('d-none');
  document.getElementById('habitoBtnGuardar').classList.remove('d-none');
  document.getElementById('habitoBtnGuardar').disabled = false;
  document.getElementById('habitoBtnGuardar').innerHTML = '<i class="ti ti-device-floppy me-1"></i> Guardar avance';
  document.getElementById('habitoGraficoHistorial').innerHTML = '';

  if (chartHabito) {
    chartHabito.destroy();
    chartHabito = null;
  }

  Modal.getOrCreateInstance(document.getElementById('modalRegistrarAvanceHabito')).show();
  cargarHabito(avancesUrl);
});

function cargarHabito(id) {
  fetch(id, {
    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }
  })
    .then(r => {
      if (!r.ok) throw new Error('No se pudo cargar el hábito.');
      return r.json();
    })
    .then(data => {
      if (id === avancesUrl) renderizar(data);
    })
    .catch(() => {
      document.getElementById('habitoSkeleton').innerHTML =
        '<p class="text-danger">Error al cargar. Intenta de nuevo.</p>';
    });
}

function renderizar(data) {
  document.getElementById('habitoSkeleton').classList.add('d-none');
  document.getElementById('habitoContenido').classList.remove('d-none');

  // Subtítulo con la fecha del período actual
  const fechaPeriodo = new Date(data.periodo_actual_inicio + 'T00:00:00').toLocaleDateString('es-CO', {
    day: '2-digit',
    month: 'long',
    year: 'numeric'
  });
  document.getElementById('modalHabitoSubtitulo').textContent = `Período: ${fechaPeriodo}`;

  const inputPuntaje = document.getElementById('habitoInputPuntaje');
  const btnMinus = document.getElementById('habitoBtnMinus');
  const btnPlus = document.getElementById('habitoBtnPlus');
  const btnGuardar = document.getElementById('habitoBtnGuardar');
  const aviso = document.getElementById('habitoAvisoRegistrado');

  if (data.periodo_registrado) {
    // Ya registrado: mostrar valor bloqueado
    inputPuntaje.value = data.puntaje_actual ?? 0;
    inputPuntaje.disabled = true;
    btnMinus.disabled = true;
    btnPlus.disabled = true;
    btnGuardar.classList.add('d-none');
    aviso.classList.remove('d-none');
    document.getElementById('habitoProximoPeriodo').textContent =
      ' Podrás registrar un nuevo avance en el siguiente período.';
  } else {
    // Disponible: prellenar con el último puntaje si existe
    inputPuntaje.value = data.puntaje_anterior ?? 0;
    inputPuntaje.disabled = false;
    btnMinus.disabled = false;
    btnPlus.disabled = false;
    // Restaurar botón siempre (puede venir de un submit previo)
    btnGuardar.disabled = false;
    btnGuardar.innerHTML = '<i class="ti ti-device-floppy me-1"></i> Guardar avance';
    btnGuardar.classList.remove('d-none');
    aviso.classList.add('d-none');
  }

  // Historial
  renderizarHistorial(data.avances);
}

function renderizarHistorial(avances) {
  const contenedor = document.getElementById('habitoTablaHistorial');
  const grafico = document.getElementById('habitoGraficoHistorial');
  grafico.innerHTML = '';

  if (!avances || avances.length === 0) {
    contenedor.innerHTML = '<p class="text-muted text-center py-3">Aún no hay registros anteriores.</p>';
    return;
  }

  // Tabla
  let tabla = '<div class="table-responsive"><table class="table table-sm table-bordered">';
  tabla += '<thead class="table-light"><tr><th>Período</th><th class="text-center">Puntaje</th></tr></thead><tbody>';
  avances.forEach(a => {
    const fecha = new Date(a.periodo_inicio + 'T00:00:00').toLocaleDateString('es-CO', {
      day: '2-digit',
      month: 'short',
      year: 'numeric'
    });
    tabla += `<tr><td>${fecha}</td><td class="text-center fw-semibold">${a.puntaje}</td></tr>`;
  });
  tabla += '</tbody></table></div>';
  contenedor.innerHTML = tabla;

  // Gráfica de línea
  const categorias = avances.map(a =>
    new Date(a.periodo_inicio + 'T00:00:00').toLocaleDateString('es-CO', { day: '2-digit', month: 'short' })
  );
  const valores = avances.map(a => a.puntaje);

  chartHabito = new ApexCharts(grafico, {
    series: [{ name: 'Puntaje', data: valores }],
    chart: { type: 'line', height: 200, toolbar: { show: false }, zoom: { enabled: false } },
    stroke: { curve: 'smooth', width: 2 },
    markers: { size: 5 },
    xaxis: { categories: categorias },
    yaxis: { min: 0, max: 10, tickAmount: 5 },
    colors: ['#696cff'],
    tooltip: { y: { formatter: val => val + ' / 10' } }
  });
  chartHabito.render();
}

document.getElementById('habitoBtnMinus').addEventListener('click', function () {
  const inp = document.getElementById('habitoInputPuntaje');
  inp.value = Math.max(0, parseInt(inp.value || 0) - 1);
});
document.getElementById('habitoBtnPlus').addEventListener('click', function () {
  const inp = document.getElementById('habitoInputPuntaje');
  inp.value = Math.min(10, parseInt(inp.value || 0) + 1);
});

document.getElementById('formHabitoAvance').addEventListener('submit', function (e) {
  e.preventDefault();

  const btnGuardar = document.getElementById('habitoBtnGuardar');
  btnGuardar.disabled = true;
  btnGuardar.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

  const puntaje = parseInt(document.getElementById('habitoInputPuntaje').value) || 0;

  const urlDelHabito = avancesUrl;
  fetch(guardarUrl, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-CSRF-TOKEN': csrf
    },
    body: JSON.stringify({ puntaje })
  })
    .then(r => r.json())
    .then(data => {
      if (urlDelHabito !== avancesUrl) return;
      if (data.success) {
        // Recargar el modal para mostrar estado bloqueado y nueva gráfica
        document.getElementById('habitoSkeleton').classList.remove('d-none');
        document.getElementById('habitoContenido').classList.add('d-none');
        if (chartHabito) {
          chartHabito.destroy();
          chartHabito = null;
        }
        cargarHabito(avancesUrl);
      } else {
        alert(data.error || data.message || 'Error al guardar.');
        btnGuardar.disabled = false;
        btnGuardar.innerHTML = '<i class="ti ti-device-floppy me-1"></i> Guardar avance';
      }
    })
    .catch(() => {
      alert('Error de conexión. Intenta de nuevo.');
      btnGuardar.disabled = false;
      btnGuardar.innerHTML = '<i class="ti ti-device-floppy me-1"></i> Guardar avance';
    });
});
