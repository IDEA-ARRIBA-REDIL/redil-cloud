<style>
  .boxShadow {
    padding: 19px;
    box-shadow: 0px 3px 7px #d4d4d4;
    border-radius: 9px;
    margin-bottom: 7px;
  }

  .texto-danger {
    color: #AA1A1E !important;
  }

  .card-area-box {
    border-radius: 10px;
    border: 1px solid #e0e0e0;
    background: #fff;
    overflow: hidden;
    margin-bottom: 10px;
  }

  .card-area-promedio {
    border-radius: 10px;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
    border: 1px solid #e0e0e0;
    background: #fff;
  }

  .card-area-box .card-area-promedio {
    border: none;
    border-radius: 0;
    margin-bottom: 0;
    cursor: pointer;
    user-select: none;
    transition: background-color 0.15s ease;
  }

  .card-area-box .card-area-promedio:hover {
    background-color: #f8f9fa;
  }

  .chevron-icon {
    transition: transform 0.25s ease;
  }

  .card-area-promedio[aria-expanded="true"] .chevron-icon {
    transform: rotate(180deg);
  }

  /* ── Estilos de impresión / PDF ─────────────────────────── */
  @media print {
    @page {
      size: A4 portrait;
      margin: 18mm 15mm 18mm 15mm;
    }

    /* Ocultar elementos de navegación y acciones */
    .navbar-resumen,
    .btn-descargar-pdf,
    .btn-toggle-habitos,
    .waves-effect,
    .chevron-icon {
      display: none !important;
    }

    /* Quitar sombras y ajustar fondo */
    body, .layout-wrapper, .layout-container,
    .content-wrapper, .container-xxl {
      background: #fff !important;
    }

    .boxShadow {
      box-shadow: none !important;
      border: 1px solid #e0e0e0 !important;
      break-inside: avoid;
    }

    .card-area-box,
    .card-area-promedio {
      break-inside: avoid;
    }

    .collapse-habitos {
      display: block !important;
      height: auto !important;
      visibility: visible !important;
    }

    /* Asegurar que el gráfico no se parta */
    #polarChartResumen {
      break-inside: avoid;
    }

    /* Padding del contenedor principal */
    .contenido-resumen {
      padding: 0 !important;
    }
  }
</style>
