import ApexCharts from 'apexcharts-clevision';
import Swal from 'sweetalert2';

const formulario = document.querySelector('[data-evaluacion-rueda]');

if (formulario) iniciarEvaluacion(formulario);

function iniciarEvaluacion(form) {
  const pasos = [...form.querySelectorAll('[data-paso-rueda]')];
  const atras = document.querySelectorAll('[data-volver-evaluacion]');
  const siguiente = form.querySelector('[data-avanzar]');
  const guardar = form.querySelector('[type="submit"]');
  const areas = [...form.querySelectorAll('[data-area-rueda]')].filter(area => area.querySelector('[data-pregunta]'));
  const graficos = new Map();
  let paso = 0;

  function mostrarPaso(indice) {
    paso = indice;
    pasos.forEach((elemento, posicion) => elemento.classList.toggle('d-none', posicion !== paso));
    atras.forEach(boton => boton.classList.toggle('d-none', paso === 0));
    siguiente.classList.toggle('d-none', paso === pasos.length - 1);
    guardar.classList.toggle('d-none', paso !== pasos.length - 1);
    actualizarPromedios();
  }

  function mostrarPromedio(elemento, promedio, minimo) {
    if (!elemento) return;

    elemento.textContent = promedio.toFixed(1);
    elemento.classList.toggle('text-success', promedio >= minimo);
    elemento.classList.toggle('text-danger', promedio < minimo);
  }

  function grafico(elemento, series, labels, colors, maximo) {
    if (!elemento) return;

    const datos = { series, labels, colors };
    if (graficos.has(elemento)) {
      graficos.get(elemento).updateOptions(datos, false, false);
      return;
    }

    const chart = new ApexCharts(elemento, {
      ...datos,
      chart: { type: 'polarArea', height: 400, toolbar: { show: false } },
      responsive: [{ breakpoint: 1200, options: { chart: { height: 300 } } }],
      yaxis: { min: 0, max: Math.max(1, maximo), labels: { show: false } },
      legend: { position: 'bottom' },
      tooltip: { y: { formatter: valor => valor.toFixed(1) } }
    });
    graficos.set(elemento, chart);
    chart.render();
  }

  function actualizarPromedios() {
    const totales = areas.map(area => {
      const preguntas = [...area.querySelectorAll('[data-pregunta]')];
      const puntajes = preguntas.map(pregunta => Number(pregunta.querySelector('[data-calificacion]').value) || 0);
      const promedio = media(puntajes);
      const minimo = Number(area.dataset.minimoEsperado);
      mostrarPromedio(area.querySelector('[data-promedio-area]'), redondear(promedio), minimo);
      mostrarPromedio(
        form.querySelector(`[data-promedio-de-area="${area.dataset.areaRueda}"]`),
        redondear(promedio),
        minimo
      );

      if (pasos[paso].contains(area)) {
        grafico(
          area.querySelector('[data-grafico-area]'),
          puntajes,
          preguntas.map(pregunta =>
            textoParaGrafico(
              pregunta.querySelector('[data-nombre-personalizado]')?.value.trim() || pregunta.dataset.nombre
            )
          ),
          preguntas.map(pregunta => pregunta.dataset.color),
          Number(area.dataset.maximo)
        );
      }
      return promedio;
    });

    mostrarPromedio(
      form.querySelector('[data-promedio-general]'),
      redondear(media(totales)),
      Number(form.dataset.promedioMinimo)
    );
    grafico(
      pasos[paso].querySelector('[data-grafico-general]'),
      totales,
      areas.map(area => textoParaGrafico(area.dataset.nombre)),
      areas.map(area => area.dataset.color),
      10
    );
  }

  form.addEventListener('click', evento => {
    const ajuste = evento.target.closest('[data-ajuste]');
    if (!ajuste) return;

    const input = ajuste.closest('[data-pregunta]').querySelector('[data-calificacion]');
    input.value = Math.min(
      Number(input.max),
      Math.max(0, Math.round(Number(input.value)) + Number(ajuste.dataset.ajuste))
    );
    actualizarPromedios();
  });
  form.addEventListener('input', evento => {
    if (evento.target.matches('[data-calificacion], [data-nombre-personalizado]')) actualizarPromedios();
  });

  atras.forEach(boton => boton.addEventListener('click', () => mostrarPaso(paso - 1)));
  siguiente.addEventListener('click', () => {
    const invalido = pasos[paso].querySelector('input:invalid, select:invalid');
    if (invalido) {
      invalido.reportValidity();
      return;
    }

    mostrarPaso(paso + 1);
  });
  form.addEventListener('keydown', evento => {
    if (evento.key === 'Enter' && paso < pasos.length - 1 && evento.target.matches('input')) evento.preventDefault();
  });
  form.addEventListener(
    'invalid',
    evento => {
      const indice = pasos.indexOf(evento.target.closest('[data-paso-rueda]'));
      if (indice >= 0 && indice !== paso && !pasos[paso].querySelector(':invalid')) mostrarPaso(indice);
    },
    true
  );
  form.addEventListener('submit', () => {
    guardar.disabled = true;
    Swal.fire({ title: 'Guardando evaluación…', allowOutsideClick: false, showConfirmButton: false });
  });

  configurarMetas(form);
  mostrarPaso(0);
}

function configurarMetas(form) {
  const lista = form.querySelector('#contenedorMetas');
  if (!lista) return;

  const maxMetas = Number(form.dataset.maxMetas);
  const maxHabitos = Number(form.dataset.maxHabitos);
  const agregarMeta = form.querySelector('[data-agregar-meta]');

  function agregarFilaHabito(tarjeta, nombre = '') {
    const fila = form.querySelector('#templateHabito').content.firstElementChild.cloneNode(true);
    fila.querySelector('input').value = typeof nombre === 'string' ? nombre : '';
    tarjeta.querySelector('.contenedor-habitos').append(fila);
  }

  function nuevaMeta(meta = {}) {
    const tarjeta = form.querySelector('#templateMeta').content.firstElementChild.cloneNode(true);
    tarjeta.querySelector('.input-nombre-meta').value = typeof meta.nombre === 'string' ? meta.nombre : '';
    const area = tarjeta.querySelector('.select-seccion-meta');
    area.value = meta.seccion_rv_id ?? '';
    if (area.selectedIndex < 0) area.selectedIndex = 0;
    if (meta.habitos && typeof meta.habitos === 'object') {
      Object.values(meta.habitos)
        .slice(0, 20)
        .forEach(nombre => agregarFilaHabito(tarjeta, nombre));
    }
    lista.append(tarjeta);
  }

  function actualizarCampos() {
    [...lista.children].forEach((tarjeta, indice) => {
      const prefijo = `metas[${indice}]`;
      tarjeta.querySelector('.meta-numero').textContent = indice + 1;
      tarjeta.querySelector('.input-nombre-meta').name = `${prefijo}[nombre]`;
      const area = tarjeta.querySelector('.select-seccion-meta');
      area.name = `${prefijo}[seccion_rv_id]`;
      const habitos = [...tarjeta.querySelectorAll('.habito-item input')];
      habitos.forEach((input, posicion) => {
        input.name = `${prefijo}[habitos][${posicion}]`;
      });
      tarjeta.querySelector('[data-agregar-habito]').disabled = !area.value || habitos.length >= maxHabitos;
      tarjeta.querySelector('.texto-limite-habitos').classList.toggle('d-none', habitos.length < maxHabitos);
    });
    agregarMeta.disabled = lista.children.length >= maxMetas;
    form.querySelector('#textoLimiteMetas').classList.toggle('d-none', !agregarMeta.disabled);
  }

  agregarMeta.addEventListener('click', () => {
    nuevaMeta();
    actualizarCampos();
    lista.lastElementChild.querySelector('.input-nombre-meta').focus();
  });
  lista.addEventListener('change', actualizarCampos);
  lista.addEventListener('click', evento => {
    const tarjeta = evento.target.closest('.meta-card');
    if (!tarjeta) return;

    if (evento.target.closest('[data-quitar-meta]')) tarjeta.remove();
    if (evento.target.closest('[data-quitar-habito]')) evento.target.closest('.habito-item').remove();
    if (evento.target.closest('[data-agregar-habito]')) agregarFilaHabito(tarjeta);
    actualizarCampos();
  });

  const anteriores = JSON.parse(form.querySelector('[data-metas-anteriores]').textContent);
  if (anteriores && typeof anteriores === 'object') {
    Object.values(anteriores)
      .slice(0, 20)
      .filter(meta => meta && typeof meta === 'object')
      .forEach(nuevaMeta);
  }
  actualizarCampos();
}

function media(valores) {
  return valores.length ? valores.reduce((total, valor) => total + valor, 0) / valores.length : 0;
}

function redondear(valor) {
  return Math.round((valor + Number.EPSILON) * 10) / 10;
}

function textoParaGrafico(valor) {
  const elemento = document.createElement('span');
  elemento.textContent = valor;
  return elemento.innerHTML;
}
