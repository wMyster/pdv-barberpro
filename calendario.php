<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

$pageTitle = 'Agenda Visual';
require_once __DIR__ . '/includes/header.php';
?>

<div class="topbar">
  <div>
    <h2 class="page-title">📅 Agenda Visual</h2>
    <p style="color:var(--text-muted);font-size:.85rem;margin-top:2px">Visão geral interativa de todos os horários e barbeiros</p>
  </div>
  <div class="topbar-actions">
    <a href="/barberpro/agendamentos/form.php" class="btn btn-primary">
      <span>➕</span> Novo Agendamento
    </a>
  </div>
</div>

<!-- Estilos específicos para integrar o FullCalendar no Dark Mode -->
<style>
  .calendar-wrapper {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 24px;
    backdrop-filter: blur(10px);
    box-shadow: var(--shadow);
  }
  
  .fc {
    --fc-border-color: rgba(255, 255, 255, 0.08);
    --fc-daygrid-event-dot-color: var(--red);
    --fc-today-bg-color: rgba(255, 255, 255, 0.03);
    --fc-neutral-bg-color: transparent;
    --fc-list-event-hover-bg-color: rgba(255, 255, 255, 0.05);
    background: transparent;
    color: var(--text-main);
    font-family: inherit;
  }
  
  .fc .fc-toolbar {
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 20px;
  }
  
  .fc .fc-toolbar-title {
    font-size: 1.3rem;
    font-weight: 700;
    letter-spacing: -0.3px;
    color: var(--text-main);
  }
  
  .fc .fc-button-primary {
    background-color: rgba(255, 255, 255, 0.05);
    border: 1px solid var(--border);
    color: var(--text-main);
    font-size: 0.85rem;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: var(--radius-sm);
    text-transform: capitalize;
    box-shadow: none;
    transition: background var(--transition), border-color var(--transition);
  }
  
  .fc .fc-button-primary:hover {
    background-color: rgba(255, 255, 255, 0.12);
    border-color: rgba(255, 255, 255, 0.2);
  }
  
  .fc .fc-button-primary:focus, 
  .fc .fc-button-primary:active {
    box-shadow: none !important;
  }
  
  .fc .fc-button-active, 
  .fc .fc-button-primary:not(:disabled):active, 
  .fc .fc-button-primary:not(:disabled).fc-button-active {
    background-color: var(--red-glow) !important;
    border-color: var(--red) !important;
    color: var(--red) !important;
  }
  
  .fc-theme-standard td, 
  .fc-theme-standard th {
    border: 1px solid var(--border);
  }
  
  .fc-col-header-cell {
    background: rgba(255, 255, 255, 0.02);
    padding: 10px 0;
  }
  
  .fc-col-header-cell-cushion {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--text-muted);
  }
  
  .fc-timegrid-slot {
    height: 3.5em !important;
  }
  
  .fc-timegrid-slot-label-cushion {
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--text-muted);
  }
  
  .fc-event {
    cursor: pointer;
    border-radius: 8px !important;
    padding: 4px 8px !important;
    font-size: 0.78rem !important;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    border: none !important;
    transition: transform var(--transition), filter var(--transition);
  }
  
  .fc-event:hover {
    transform: translateY(-1px);
    filter: brightness(1.1);
  }
  
  .fc-event-title {
    font-weight: 600;
  }
  
  .fc-event-time {
    font-weight: 500;
    opacity: 0.85;
    margin-bottom: 2px;
  }
  
  /* Legenda de status */
  .legend-container {
    display: flex;
    gap: 16px;
    margin-top: 20px;
    flex-wrap: wrap;
    font-size: 0.8rem;
    color: var(--text-muted);
  }
  
  .legend-item {
    display: flex;
    align-items: center;
    gap: 6px;
  }
  
  .legend-color {
    width: 12px;
    height: 12px;
    border-radius: 3px;
  }
</style>

<div class="calendar-wrapper">
  <!-- Calendário montado pelo FullCalendar -->
  <div id="calendar"></div>
  
  <!-- Legenda de cores -->
  <div class="legend-container">
    <div class="legend-item">
      <div class="legend-color" style="background:#f4a261"></div>
      <span>Pendente</span>
    </div>
    <div class="legend-item">
      <div class="legend-color" style="background:#2dc653"></div>
      <span>Confirmado</span>
    </div>
    <div class="legend-item">
      <div class="legend-color" style="background:#e63946"></div>
      <span>Cancelado</span>
    </div>
  </div>
</div>

<!-- Incluir a biblioteca FullCalendar v6 -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    
    const calendar = new FullCalendar.Calendar(calendarEl, {
        locale: 'pt-br',
        timeZone: 'local',
        initialView: 'timeGridWeek',
        slotMinTime: '08:00:00', // Início padrão das barbearias
        slotMaxTime: '20:00:00', // Fim padrão
        allDaySlot: false,
        expandRows: true,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        buttonText: {
            today: 'Hoje',
            month: 'Mês',
            week: 'Semana',
            day: 'Dia'
        },
        // API carregada dinamicamente
        events: '/barberpro/agendamentos/api.php',
        
        // Exibição amigável do horário
        eventTimeFormat: {
            hour: '2-digit',
            minute: '2-digit',
            meridiem: false
        },
        
        eventClick: function(info) {
            // Permite ir direto para a edição ao clicar no agendamento
            if (info.event.url) {
                info.jsEvent.preventDefault();
                window.location.href = info.event.url;
            }
        }
    });
    
    calendar.render();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
