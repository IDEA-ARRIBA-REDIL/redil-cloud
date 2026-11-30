import ApexCharts from 'apexcharts-clevision';
import { Collapse } from 'bootstrap';
import './avance-habito';
import './avances-meta';

const resumen = document.querySelector('.contenido-resumen');
const datos = resumen.querySelector('[data-areas-resumen]');
const alternar = resumen.querySelector('#btnToggleTodosHabitos');
const paneles = [...resumen.querySelectorAll('.collapse-habitos')];

if (datos) {
  const areas = JSON.parse(datos.textContent);
  const etiquetas = areas.map(area => {
    const texto = document.createElement('span');
    texto.textContent = area.nombre;
    return texto.innerHTML;
  });

  new ApexCharts(document.querySelector('#polarChartResumen'), {
    labels: etiquetas,
    series: areas.map(area => area.promedio),
    colors: areas.map(area => area.color),
    chart: { type: 'polarArea', height: 340, toolbar: { show: false } },
    yaxis: { min: 0, max: 10, labels: { show: false } },
    legend: { position: 'bottom' },
    tooltip: { y: { formatter: promedio => promedio.toFixed(1) } }
  }).render();
}

function actualizarBotonHabitos() {
  if (alternar) {
    alternar.textContent = paneles.every(panel => panel.classList.contains('show'))
      ? 'Colapsar hábitos'
      : 'Ver hábitos';
  }
}

paneles.forEach(panel => {
  panel.addEventListener('shown.bs.collapse', actualizarBotonHabitos);
  panel.addEventListener('hidden.bs.collapse', actualizarBotonHabitos);
});
alternar?.addEventListener('click', () => {
  const expandir = paneles.some(panel => !panel.classList.contains('show'));
  paneles.forEach(panel => {
    const control = Collapse.getOrCreateInstance(panel, { toggle: false });
    if (expandir) control.show();
    else control.hide();
  });
});

resumen.querySelector('.btn-descargar-pdf').addEventListener('click', async evento => {
  const boton = evento.currentTarget;
  boton.disabled = true;
  try {
    const canvas = await window.html2canvas(resumen, {
      scale: 2,
      useCORS: true,
      backgroundColor: '#ffffff',
      ignoreElements: elemento =>
        elemento.matches('.btn-descargar-pdf, .btn-toggle-habitos, .btn-ver-avance, .btn-registrar-avance'),
      onclone: documento => {
        documento.querySelectorAll('.collapse-habitos').forEach(panel => {
          panel.style.display = 'block';
        });
      }
    });
    const enlace = document.createElement('a');
    enlace.download = 'resumen-rueda-vida.png';
    enlace.href = canvas.toDataURL('image/png');
    enlace.click();
  } catch {
    window.alert('No se pudo descargar el resumen. Intenta de nuevo.');
  } finally {
    boton.disabled = false;
  }
});
