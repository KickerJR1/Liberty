<?php
?>
<style>
  #calendarApp .fc-event,
  #calendarApp .fc-event .fc-event-title,
  #calendarApp .fc-event .fc-event-time {
    font-size: 0.80em;
  }
  #calendarApp .fc-daygrid-event,
  #calendarApp .fc-timegrid-event {
    padding-left: 0;
    padding-right: 0;
  }
</style>
<div class="row g-4">
  <div class="col-12">
    <?php if (!empty($canManageCalendar) || !empty($canManageEvents)): ?>
      <div class="d-flex flex-wrap gap-2">
        <?php if (!empty($canManageCalendar)): ?>
          <a href="/admin/calendar/events" class="btn btn-sm btn-outline-primary text-nowrap">Events</a>
          <a href="/admin/calendar/categories" class="btn btn-sm btn-outline-secondary text-nowrap">Categories</a>
        <?php endif; ?>
        <?php if (!empty($canManageEvents)): ?>
          <a href="/admin/calendar/events/create" class="btn btn-sm btn-primary text-nowrap">
            <i class="bi bi-plus-lg"></i> New Event
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="col-12">
    <div class="card shadow-sm">
      <div class="card-body">
        <div id="calendarApp" class="w-100"></div>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center gap-3">
          <div class="d-flex align-items-center">
            <h5 class="mb-0">Filters</h5>
          </div>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <label class="form-label mb-0" for="calendarDefaultView">Default View</label>
            <select class="form-select form-select-sm w-auto" id="calendarDefaultView">
              <option value="dayGridMonth" <?= $defaultView === 'dayGridMonth' ? 'selected' : '' ?>>Month</option>
              <option value="timeGridWeek" <?= $defaultView === 'timeGridWeek' ? 'selected' : '' ?>>Week</option>
              <option value="timeGridDay" <?= $defaultView === 'timeGridDay' ? 'selected' : '' ?>>Day</option>
              <option value="listMonth" <?= $defaultView === 'listMonth' ? 'selected' : '' ?>>Agenda</option>
            </select>
          </div>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <button class="btn btn-outline-secondary btn-sm" type="button" data-filter-action="show-all">Show All</button>
            <button class="btn btn-outline-secondary btn-sm" type="button" data-filter-action="hide-all">Hide All</button>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1" id="calendarCategoryFilters">
            <?php
              $defaultCheckedNames = ['services', 'church events'];
              $hasPreferences = !empty($preferences);
            ?>
            <?php foreach ($categories as $category): ?>
              <?php
                if (strcasecmp($category['name'], 'Pastor Calendar') === 0) {
                    continue;
                }
              ?>
              <?php
                $checked = false;
                if ($hasPreferences) {
                  $checked = !empty($preferences[$category['id']]);
                } else {
                  $checked = in_array(strtolower($category['name']), $defaultCheckedNames, true);
                }
              ?>
              <label class="d-flex align-items-center gap-2 border rounded px-2 py-1 bg-light">
                <input class="form-check-input me-1" type="checkbox" value="<?= (int)$category['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                <span class="badge border" style="background: <?= htmlspecialchars($category['color']) ?>">&nbsp;</span>
                <span><?= htmlspecialchars($category['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <?php if (!empty($canSavePreferences)): ?>
            <button class="btn btn-primary btn-sm ms-auto" id="saveCalendarPrefs">Save Preferences</button>
          <?php else: ?>
            <small class="text-muted">Sign in to save calendar filters.</small>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="calendarEventModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" data-event-title>Event</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <div class="text-muted small" data-event-datetime></div>
        </div>
        <div class="mb-3">
          <span class="badge rounded-pill" data-event-category></span>
        </div>
        <div class="mb-3" data-event-description></div>
        <div class="mb-0 text-muted small" data-event-location></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <?php if (!empty($canEditModal)): ?>
          <a href="#" class="btn btn-primary" id="calendarEventEditBtn" target="_self">Edit</a>
          <button type="button" class="btn btn-outline-danger" id="calendarEventDeleteBtn">Delete</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.9/index.global.min.css">
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.9/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/daygrid@6.1.9/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/timegrid@6.1.9/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/list@6.1.9/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/interaction@6.1.9/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/bootstrap5@6.1.9/index.global.min.js"></script>

<script>
  (function () {
    const calendarEl = document.getElementById('calendarApp');
    if (!calendarEl) {
      return;
    }

    const filtersEl = document.getElementById('calendarCategoryFilters');
    const savePrefsBtn = document.getElementById('saveCalendarPrefs');
    const defaultViewSelect = document.getElementById('calendarDefaultView');
    const csrfToken = <?= json_encode($csrfToken) ?>;
    const canManageEvents = <?= !empty($canManageEvents) ? 'true' : 'false' ?>;
    const canSavePrefs = <?= !empty($canSavePreferences) ? 'true' : 'false' ?>;
    const canEditModal = <?= !empty($canEditModal) ? 'true' : 'false' ?>;

    function selectedCategories() {
      const values = [];
      filtersEl.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
        if (checkbox.checked) {
          values.push(checkbox.value);
        }
      });
      return values;
    }

    function fetchEvents(info, success, failure) {
      const params = new URLSearchParams();
      params.set('start', info.startStr);
      params.set('end', info.endStr);
      const categories = selectedCategories();
      if (!categories.length) {
        success([]);
        return;
      } else {
        params.set('categories', categories.join(','));
      }

      fetch('/calendar/events?' + params.toString(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
        .then((response) => {
          if (!response.ok) {
            throw new Error('Failed to load events');
          }
          return response.json();
        })
        .then((data) => {
          success(data.map(event => ({
            id: event.id,
            title: event.title,
            start: event.start,
            end: event.end,
            allDay: event.allDay,
            backgroundColor: event.category?.color || '#0d6efd',
            borderColor: event.category?.color || '#0d6efd',
            textColor: '#ffffff',
            extendedProps: event
          })));
        })
        .catch((error) => {
          console.error(error);
          if (failure) failure(error);
        });
    }

    function savePreferences() {
      if (!canSavePrefs) {
        return;
      }
      const payload = {
        _token: csrfToken,
        default_view: defaultViewSelect.value,
        visibility: {}
      };
      filtersEl.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
        payload.visibility[checkbox.value] = checkbox.checked ? 1 : 0;
      });
      fetch('/calendar/preferences', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(payload)
      }).then(() => {
        const toast = document.createElement('div');
        toast.className = 'alert alert-success position-fixed top-0 end-0 m-3';
        toast.textContent = 'Preferences saved.';
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 2000);
      });
    }

    if (savePrefsBtn) {
      savePrefsBtn.addEventListener('click', savePreferences);
    }

    document.querySelectorAll('[data-filter-action]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const action = btn.getAttribute('data-filter-action');
        filtersEl.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
          checkbox.checked = action === 'show-all';
        });
        calendar.refetchEvents();
      });
    });

    filtersEl.addEventListener('change', () => {
      calendar.refetchEvents();
    });

    if (typeof FullCalendar === 'undefined' || typeof FullCalendar.Calendar !== 'function') {
      console.error('FullCalendar assets failed to load.');
      calendarEl.innerHTML = '<div class="alert alert-danger mb-0">Calendar assets failed to load. Please refresh the page.</div>';
      return;
    }

    const modalEl = document.getElementById('calendarEventModal');
    let modalInstance = null;

    function getModalInstance() {
      if (!modalEl) {
        return null;
      }
      if (modalInstance) {
        return modalInstance;
      }
      if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
        return null;
      }
      modalInstance = new bootstrap.Modal(modalEl);
      return modalInstance;
    }

    const titleEl = modalEl?.querySelector('[data-event-title]');
    const datetimeEl = modalEl?.querySelector('[data-event-datetime]');
    const categoryEl = modalEl?.querySelector('[data-event-category]');
    const descriptionEl = modalEl?.querySelector('[data-event-description]');
    const locationEl = modalEl?.querySelector('[data-event-location]');
    const editBtn = document.getElementById('calendarEventEditBtn');
    const deleteBtn = document.getElementById('calendarEventDeleteBtn');

    function formatDateRange(start, end, allDay) {
      const optionsDate = { weekday: 'short', month: 'short', day: 'numeric' };
      const optionsTime = { hour: 'numeric', minute: '2-digit' };
      const startDate = new Date(start);
      const endDate = end ? new Date(end) : null;
      if (allDay) {
        if (endDate && endDate.toDateString() !== startDate.toDateString()) {
          return `${startDate.toLocaleDateString(undefined, optionsDate)} - ${endDate.toLocaleDateString(undefined, optionsDate)}`;
        }
        return `${startDate.toLocaleDateString(undefined, optionsDate)} (All Day)`;
      }
      if (endDate && endDate.toDateString() !== startDate.toDateString()) {
        return `${startDate.toLocaleDateString(undefined, optionsDate)} ${startDate.toLocaleTimeString(undefined, optionsTime)} - ${endDate.toLocaleDateString(undefined, optionsDate)} ${endDate.toLocaleTimeString(undefined, optionsTime)}`;
      }
      const endTime = endDate ? endDate.toLocaleTimeString(undefined, optionsTime) : '';
      return `${startDate.toLocaleDateString(undefined, optionsDate)} ${startDate.toLocaleTimeString(undefined, optionsTime)}${endTime ? ' - ' + endTime : ''}`;
    }

    const calendar = new FullCalendar.Calendar(calendarEl, {
      themeSystem: 'bootstrap5',
      initialView: defaultViewSelect.value,
      height: 'auto',
      headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
      },
      events: fetchEvents,
      eventDidMount: function (info) {
        const color = info.event.backgroundColor || '#0d6efd';
        info.el.style.backgroundColor = color;
        info.el.style.borderColor = color;
        info.el.style.color = '#ffffff';
        info.el.classList.add('text-truncate', 'py-1', 'rounded');
        info.el.style.fontSize = '0.80em';
        info.el.style.paddingLeft = '0';
        info.el.style.paddingRight = '0';
        info.el.querySelector('.fc-event-time')?.classList.add('fw-semibold');
        info.el.querySelector('.fc-event-title')?.classList.add('fw-semibold');
      },
      eventClick: function (info) {
        const modal = getModalInstance();
        if (!modal || !info.event) {
          return;
        }
        const data = info.event.extendedProps || {};
        const dateRange = formatDateRange(info.event.start, info.event.end || info.event.start, info.event.allDay);
        if (titleEl) {
          titleEl.textContent = info.event.title;
        }
        if (datetimeEl) {
          datetimeEl.textContent = dateRange;
        }
        if (categoryEl) {
          const categoryName = data.category?.name || 'Event';
          const categoryColor = data.category?.color || '#0d6efd';
          categoryEl.textContent = categoryName;
          categoryEl.style.backgroundColor = categoryColor;
          categoryEl.style.color = '#fff';
        }
        if (descriptionEl) {
          const desc = data.meta?.description || data.description || '';
          descriptionEl.innerHTML = desc ? `<p class="mb-0">${desc.replace(/\n/g, '<br>')}</p>` : '<p class="mb-0 text-muted">No additional details.</p>';
        }
        if (locationEl) {
          const location = data.meta?.location || data.location || '';
          locationEl.textContent = location ? `Location: ${location}` : '';
          locationEl.classList.toggle('d-none', !location);
        }
        if (editBtn) {
          if (canEditModal) {
            const occurrenceStart = encodeURIComponent(info.event.startStr);
            editBtn.href = `/admin/calendar/events/${info.event.id}/edit?occurrence_start=${occurrenceStart}`;
            editBtn.dataset.eventId = info.event.id;
            editBtn.dataset.occurrenceStart = info.event.startStr;
            editBtn.dataset.recurrenceType = data.recurrence_type || 'none';
            editBtn.classList.remove('d-none');
          } else {
            editBtn.classList.add('d-none');
          }
        }
        if (deleteBtn) {
          if (canEditModal) {
            deleteBtn.dataset.eventId = info.event.id;
            deleteBtn.dataset.occurrenceStart = info.event.startStr;
            deleteBtn.dataset.recurrenceType = data.recurrence_type || 'none';
            deleteBtn.classList.remove('d-none');
          } else {
            deleteBtn.classList.add('d-none');
          }
        }
        modal.show();
      },
      editable: canManageEvents,
      eventDrop: handleEventMove,
      eventResize: handleEventMove
    });

    function determineMoveScope(event) {
      const recurrenceType = event?.extendedProps?.recurrence_type || 'none';
      const isRecurring = recurrenceType && recurrenceType !== 'none';
      if (!isRecurring) {
        return 'series';
      }
      const applyAll = window.confirm('This is a recurring event. Click OK to update all occurrences, or Cancel to update only this occurrence and stop the series from repeating.');
      return applyAll ? 'series' : 'occurrence';
    }

    function handleEventMove(info) {
      if (!canManageEvents) {
        info.revert();
        return;
      }
      const scope = determineMoveScope(info.event);
      fetch(`/calendar/events/${info.event.id}/move`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
          _token: csrfToken,
          start: info.event.startStr,
          end: info.event.endStr || info.event.startStr,
          scope,
          original_start: info.oldEvent?.startStr || info.event.startStr
        })
      }).then((response) => {
        if (!response.ok) {
          info.revert();
          return;
        }
        calendar.refetchEvents();
      }).catch(() => info.revert());
    }

    function handleEventDelete(eventId, occurrenceStart, recurrenceType) {
      if (!canManageEvents) {
        return;
      }
      let scope = 'series';
      if (recurrenceType && recurrenceType !== 'none') {
        const deleteAll = window.confirm('Delete all occurrences (OK) or only this one (Cancel)?');
        scope = deleteAll ? 'series' : 'occurrence';
      }
      const params = new URLSearchParams();
      params.set('_token', csrfToken);
      params.set('scope', scope);
      if (occurrenceStart) {
        params.set('occurrence_start', occurrenceStart);
      }
      fetch(`/admin/calendar/events/${eventId}/delete`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: params.toString()
      }).then((response) => {
        if (!response.ok) {
          return;
        }
        calendar.refetchEvents();
        const modal = getModalInstance();
        modal?.hide();
      });
    }

    defaultViewSelect.addEventListener('change', () => {
      calendar.changeView(defaultViewSelect.value);
      if (canSavePrefs) {
        savePreferences();
      }
    });

    if (deleteBtn) {
      deleteBtn.addEventListener('click', () => {
        const eventId = deleteBtn.dataset.eventId;
        const occurrenceStart = deleteBtn.dataset.occurrenceStart;
        const recurrenceType = deleteBtn.dataset.recurrenceType || 'none';
        handleEventDelete(eventId, occurrenceStart, recurrenceType);
      });
    }

    calendar.render();
  })();
</script>
