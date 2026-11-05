/**
 * ==============================================================================
 * CONTROLADOR FRONTEND UNIFICADO - VIÑA GRAN HIDALGO (VGH SGI)
 * Gestión de Sidebar Responsive, Drawer Móvil, Persistencia y Gráficos
 * ==============================================================================
 */

(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    initSidebar();
    initCharts();
  });

  /**
   * Inicializa la barra lateral con soporte para Escritorio y Móvil
   */
  function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (!sidebar || !sidebarToggle) return;

    // 1. En escritorio (> 992px), restaurar estado guardado
    const isCollapsedSaved = localStorage.getItem('vgh_sidebar_collapsed') === 'true';
    if (window.innerWidth > 992 && isCollapsedSaved) {
      sidebar.classList.add('collapsed');
      if (mainContent) mainContent.classList.add('expanded');
    }

    // 2. Evento Click en el Botón Hamburguesa Principal
    sidebarToggle.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();

      if (window.innerWidth <= 992) {
        // En móvil/tablet: abrir/cerrar cajón lateral (Drawer)
        const isOpen = sidebar.classList.toggle('mobile-open');
        if (backdrop) backdrop.classList.toggle('active', isOpen);
        document.body.style.overflow = isOpen ? 'hidden' : '';
      } else {
        // En escritorio: colapsar/expandir a modo compacto
        const isCollapsed = sidebar.classList.toggle('collapsed');
        if (mainContent) mainContent.classList.toggle('expanded', isCollapsed);
        localStorage.setItem('vgh_sidebar_collapsed', isCollapsed ? 'true' : 'false');
      }
    });

    // 3. Botón 'X' dentro del Drawer móvil
    if (sidebarCloseBtn) {
      sidebarCloseBtn.addEventListener('click', function (e) {
        e.preventDefault();
        closeMobileSidebar();
      });
    }

    // 4. Clic en el Backdrop oscuro para cerrar
    if (backdrop) {
      backdrop.addEventListener('click', function () {
        closeMobileSidebar();
      });
    }

    // 5. Cerrar al presionar la tecla ESC
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
        closeMobileSidebar();
      }
    });

    // 6. Cierre automático al redimensionar si pasa a escritorio
    window.addEventListener('resize', function () {
      if (window.innerWidth > 992) {
        if (sidebar.classList.contains('mobile-open')) {
          closeMobileSidebar();
        }
        const isCollapsed = localStorage.getItem('vgh_sidebar_collapsed') === 'true';
        sidebar.classList.toggle('collapsed', isCollapsed);
        if (mainContent) mainContent.classList.toggle('expanded', isCollapsed);
      } else {
        sidebar.classList.remove('collapsed');
        if (mainContent) mainContent.classList.remove('expanded');
      }
    });

    function closeMobileSidebar() {
      sidebar.classList.remove('mobile-open');
      if (backdrop) backdrop.classList.remove('active');
      document.body.style.overflow = '';
    }
  }

  /**
   * Inicializa los gráficos de Chart.js si se encuentran los canvas en el DOM
   */
  function initCharts() {
    const dData = window.dashboardData || {};

    // Gráfico 1: Labores por Período (Line Chart)
    const ctx1 = document.getElementById('laboresChart');
    if (ctx1 && typeof Chart !== 'undefined') {
      const labels1 = (dData.laboresLabels && dData.laboresLabels.length > 0)
        ? dData.laboresLabels
        : ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun'];
      const data1 = (dData.laboresData && dData.laboresData.length > 0)
        ? dData.laboresData
        : [12, 19, 15, 25, 22, 30];

      new Chart(ctx1, {
        type: 'line',
        data: {
          labels: labels1,
          datasets: [{
            label: 'Labores Realizadas',
            data: data1,
            borderColor: '#722F37',
            backgroundColor: 'rgba(114, 47, 55, 0.12)',
            borderWidth: 3,
            fill: true,
            tension: 0.35,
            pointBackgroundColor: '#722F37',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: false
            },
            tooltip: {
              backgroundColor: '#2D1B2E',
              titleFont: { family: "'Playfair Display', serif", size: 13 },
              bodyFont: { family: "'Source Sans Pro', sans-serif", size: 12 },
              padding: 10,
              cornerRadius: 8
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              grid: {
                color: 'rgba(0, 0, 0, 0.05)'
              },
              ticks: {
                font: { family: "'Source Sans Pro', sans-serif" }
              }
            },
            x: {
              grid: {
                display: false
              },
              ticks: {
                font: { family: "'Source Sans Pro', sans-serif" }
              }
            }
          }
        }
      });
    }

    // Gráfico 2: Distribución de Personal (Doughnut Chart)
    const ctx2 = document.getElementById('workersChart');
    if (ctx2 && typeof Chart !== 'undefined') {
      const labels2 = (dData.workersLabels && dData.workersLabels.length > 0)
        ? dData.workersLabels
        : ['Indefinido', 'Plazo Fijo', 'Temporada', 'Honorarios'];
      const data2 = (dData.workersData && dData.workersData.length > 0)
        ? dData.workersData
        : [45, 25, 20, 10];

      new Chart(ctx2, {
        type: 'doughnut',
        data: {
          labels: labels2,
          datasets: [{
            data: data2,
            backgroundColor: [
              '#27AE60',
              '#2980B9',
              '#E67E22',
              '#8E44AD',
              '#C0392B'
            ],
            borderWidth: 3,
            borderColor: '#ffffff',
            hoverOffset: 6
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              position: 'bottom',
              labels: {
                padding: 14,
                usePointStyle: true,
                pointStyle: 'circle',
                font: { family: "'Source Sans Pro', sans-serif", size: 12 }
              }
            },
            tooltip: {
              backgroundColor: '#2D1B2E',
              padding: 10,
              cornerRadius: 8
            }
          },
          cutout: '68%'
        }
      });
    }
  }
})();