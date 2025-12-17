<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for form.
 */
$isEdit = !empty($event);
$action = $isEdit ? "/admin/calendar/events/{$event['id']}/update" : '/admin/calendar/events';
$occurrenceStart = $_GET['occurrence_start'] ?? $_POST['occurrence_start'] ?? null;

$formStart = $event['start_at'] ?? null;
$formEnd = $event['end_at'] ?? null;
if ($occurrenceStart && !empty($event['start_at']) && !empty($event['end_at'])) {
    try {
        $occStartDt = new \DateTimeImmutable($occurrenceStart);
        $baseStart = new \DateTimeImmutable($event['start_at']);
        $baseEnd = new \DateTimeImmutable($event['end_at']);
        $duration = $baseStart->diff($baseEnd);
        $formStart = $occStartDt->format('Y-m-d H:i:s');
        $formEnd = $occStartDt->add($duration)->format('Y-m-d H:i:s');
    } catch (\Throwable $e) {
        // Fallback silently to stored values
    }
}
?>

<div class="mb-4">
  <a href="/admin/calendar/events" class="btn btn-link">&larr; Back to Events</a>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <h3 class="mb-4"><?= $isEdit ? 'Edit Event' : 'Create Event' ?></h3>
    <form method="POST" action="<?= $action ?>" enctype="multipart/form-data">
      <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
      <?php if ($occurrenceStart): ?>
        <input type="hidden" name="occurrence_start" value="<?= htmlspecialchars($occurrenceStart) ?>">
      <?php endif; ?>
      <div class="row g-4">
        <div class="col-lg-8">
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($event['title'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($event['description'] ?? '') ?></textarea>
          </div>
          <div class="mb-3 form-check">
            <input class="form-check-input" type="checkbox" name="all_day" id="allDayCheckbox" <?= !empty($event['all_day']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="allDayCheckbox">All Day Event</label>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Start</label>
              <input type="datetime-local" class="form-control" name="start_at" value="<?= !empty($formStart) ? date('Y-m-d\TH:i', strtotime($formStart)) : '' ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">End</label>
              <input type="datetime-local" class="form-control" name="end_at" value="<?= !empty($formEnd) ? date('Y-m-d\TH:i', strtotime($formEnd)) : '' ?>" required>
            </div>
          </div>
          <div class="mb-3 mt-3">
            <label class="form-label">Location</label>
            <input type="text" class="form-control" name="location" value="<?= htmlspecialchars($event['location'] ?? '') ?>">
          </div>
          <?php $isRecurring = $isEdit && (($event['recurrence_type'] ?? 'none') !== 'none'); ?>
          <?php if ($isRecurring): ?>
            <div class="mb-3 p-3 border rounded" style="background:#fff9d6;">
              <div class="fw-semibold mb-2">Apply changes to</div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="update_scope" id="updateScopeSeries" value="series" checked>
                <label class="form-check-label" for="updateScopeSeries">All occurrences in this series</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="update_scope" id="updateScopeOccurrence" value="occurrence">
                <label class="form-check-label" for="updateScopeOccurrence">Only this occurrence (stop repeating)</label>
              </div>
              <div class="mt-2 small text-muted">Choosing "Only this occurrence" converts this event to a single, non-recurring entry.</div>
            </div>
          <?php else: ?>
            <input type="hidden" name="update_scope" value="series">
          <?php endif; ?>
          <div class="mb-3">
            <label class="form-label">Attachments</label>
            <input type="file" class="form-control" name="attachments[]" multiple>
            <small class="text-muted">Optional supporting files (PDF, images, etc.).</small>
            <?php if (!empty($attachments)): ?>
              <ul class="list-group mt-2">
                <?php foreach ($attachments as $attachment): ?>
                  <li class="list-group-item d-flex justify-content-between align-items-center">
                    <a href="<?= htmlspecialchars($attachment['file_path']) ?>" target="_blank"><?= htmlspecialchars($attachment['file_name']) ?></a>
                    <button class="btn btn-sm btn-outline-danger" name="delete_attachment" value="<?= (int)$attachment['id'] ?>">Remove</button>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="mb-3">
            <label class="form-label">Category</label>
            <select class="form-select" name="category_id" required>
              <option value="">Select category</option>
              <?php foreach ($categories as $category): ?>
                <?php if (strcasecmp($category['name'], 'Pastor Calendar') === 0) { continue; } ?>
                <option value="<?= (int)$category['id'] ?>" <?= (!empty($event['category_id']) && (int)$event['category_id'] === (int)$category['id']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($category['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Visibility</label>
            <select class="form-select" name="visibility">
              <option value="public" <?= ($event['visibility'] ?? 'public') === 'public' ? 'selected' : '' ?>>Public</option>
              <option value="private" <?= ($event['visibility'] ?? 'public') === 'private' ? 'selected' : '' ?>>Private</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Recurrence</label>
            <select class="form-select" name="recurrence_type" id="recurrenceType">
              <?php $recurrence = $event['recurrence_type'] ?? 'none'; ?>
              <option value="none" <?= $recurrence === 'none' ? 'selected' : '' ?>>Does not repeat</option>
              <option value="daily" <?= $recurrence === 'daily' ? 'selected' : '' ?>>Daily</option>
              <option value="weekly" <?= $recurrence === 'weekly' ? 'selected' : '' ?>>Weekly</option>
              <option value="monthly" <?= $recurrence === 'monthly' ? 'selected' : '' ?>>Monthly</option>
              <option value="yearly" <?= $recurrence === 'yearly' ? 'selected' : '' ?>>Yearly</option>
            </select>
          </div>
          <div class="mb-3" id="recurrenceDetails" style="<?= $recurrence === 'none' ? 'display:none' : '' ?>">
            <label class="form-label">Repeat Every</label>
            <input type="number" class="form-control" name="recurrence_interval" min="1" value="<?= (int)($event['recurrence_interval'] ?? 1) ?>">
            <div class="mt-3" id="weeklyDays" style="<?= $recurrence === 'weekly' ? '' : 'display:none' ?>">
              <label class="form-label">Days of Week</label>
              <?php
                $weekdays = explode(',', strtolower($event['recurrence_weekdays'] ?? ''));
                $dayOptions = ['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'];
              ?>
              <div class="d-flex flex-wrap gap-2">
                <?php foreach ($dayOptions as $value => $label): ?>
                  <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="recurrence_weekdays[]" value="<?= $value ?>" <?= in_array($value, $weekdays, true) ? 'checked' : '' ?>>
                    <span><?= $label ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="mt-3" id="monthlyOptions" style="<?= $recurrence === 'monthly' ? '' : 'display:none' ?>">
              <?php
                $monthMode = $event['recurrence_month_mode'] ?? 'day_of_month';
                $monthDay = (int)($event['recurrence_month_day'] ?? (!empty($event['start_at']) ? date('j', strtotime($event['start_at'])) : 1));
                $monthWeek = (int)($event['recurrence_month_week'] ?? 1);
                $monthWeekday = strtolower($event['recurrence_month_weekday'] ?? (!empty($event['start_at']) ? strtolower(date('D', strtotime($event['start_at']))) : 'mon'));
                $weekNums = [1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th', -1 => 'Last'];
              ?>
              <label class="form-label">Monthly Pattern</label>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="recurrence_month_mode" value="day_of_month" id="monthModeDay" <?= $monthMode === 'day_of_month' ? 'checked' : '' ?>>
                <label class="form-check-label" for="monthModeDay">
                  On day
                  <input type="number" class="form-control d-inline-block ms-2" style="width:100px;" name="recurrence_month_day" min="1" max="31" value="<?= $monthDay ?>">
                  of the month
                </label>
              </div>
              <div class="form-check mt-2">
                <input class="form-check-input" type="radio" name="recurrence_month_mode" value="nth_weekday" id="monthModeNth" <?= $monthMode === 'nth_weekday' ? 'checked' : '' ?>>
                <label class="form-check-label" for="monthModeNth">
                  On the
                  <select name="recurrence_month_week" class="form-select d-inline-block ms-2" style="width:auto;">
                    <?php foreach ($weekNums as $val => $label): ?>
                      <option value="<?= $val ?>" <?= $monthWeek === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                  </select>
                  <select name="recurrence_month_weekday" class="form-select d-inline-block ms-2" style="width:auto;">
                    <?php foreach ($dayOptions as $value => $label): ?>
                      <option value="<?= $value ?>" <?= $monthWeekday === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                  </select>
                  of the month
                </label>
              </div>
            </div>
            <div class="mt-3" id="yearlyOptions" style="<?= $recurrence === 'yearly' ? '' : 'display:none' ?>">
              <?php
                $yearMode = $event['recurrence_year_mode'] ?? 'date';
                $yearMonth = (int)($event['recurrence_year_month'] ?? (!empty($event['start_at']) ? date('n', strtotime($event['start_at'])) : 1));
                $yearDay = (int)($event['recurrence_year_day'] ?? (!empty($event['start_at']) ? date('j', strtotime($event['start_at'])) : 1));
                $yearWeek = (int)($event['recurrence_year_week'] ?? 1);
                $yearWeekday = strtolower($event['recurrence_year_weekday'] ?? (!empty($event['start_at']) ? strtolower(date('D', strtotime($event['start_at']))) : 'mon'));
                $yearJulian = (int)($event['recurrence_year_julian'] ?? (!empty($event['start_at']) ? (int)date('z', strtotime($event['start_at'])) + 1 : 1));
                $months = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'May',6=>'Jun',7=>'Jul',8=>'Aug',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dec'];
              ?>
              <label class="form-label d-block">Yearly Pattern</label>
              <div class="form-check mb-2">
                <input class="form-check-input" type="radio" name="recurrence_year_mode" value="date" id="yearModeDate" <?= $yearMode === 'date' ? 'checked' : '' ?>>
                <label class="form-check-label" for="yearModeDate">
                  Every
                  <select name="recurrence_year_month" class="form-select d-inline-block ms-2" style="width:auto;">
                    <?php foreach ($months as $val => $label): ?>
                      <option value="<?= $val ?>" <?= $yearMonth === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                  </select>
                  <input type="number" class="form-control d-inline-block ms-2" style="width:100px;" name="recurrence_year_day" min="1" max="31" value="<?= $yearDay ?>">
                </label>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="radio" name="recurrence_year_mode" value="nth_weekday" id="yearModeNth" <?= $yearMode === 'nth_weekday' ? 'checked' : '' ?>>
                <label class="form-check-label" for="yearModeNth">
                  On the
                  <select name="recurrence_year_week" class="form-select d-inline-block ms-2" style="width:auto;">
                    <?php foreach ($weekNums as $val => $label): ?>
                      <option value="<?= $val ?>" <?= $yearWeek === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                  </select>
                  <select name="recurrence_year_weekday" class="form-select d-inline-block ms-2" style="width:auto;">
                    <?php foreach ($dayOptions as $value => $label): ?>
                      <option value="<?= $value ?>" <?= $yearWeekday === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                  </select>
                  of
                  <select name="recurrence_year_month" class="form-select d-inline-block ms-2" style="width:auto;">
                    <?php foreach ($months as $val => $label): ?>
                      <option value="<?= $val ?>" <?= $yearMonth === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="recurrence_year_mode" value="julian" id="yearModeJulian" <?= $yearMode === 'julian' ? 'checked' : '' ?>>
                <label class="form-check-label" for="yearModeJulian">
                  On Julian day
                  <input type="number" class="form-control d-inline-block ms-2" style="width:120px;" name="recurrence_year_julian" min="1" max="366" value="<?= $yearJulian ?>">
                </label>
              </div>
            </div>
            <div class="mt-3">
              <label class="form-label">Ends</label>
              <?php $endsOn = $event['recurrence_ends_on'] ?? 'never'; ?>
              <select class="form-select" name="recurrence_ends_on" id="recurrenceEndsOn">
                <option value="never" <?= $endsOn === 'never' ? 'selected' : '' ?>>Never</option>
                <option value="date" <?= $endsOn === 'date' ? 'selected' : '' ?>>On date</option>
                <option value="count" <?= $endsOn === 'count' ? 'selected' : '' ?>>After # occurrences</option>
              </select>
            </div>
            <div class="mt-3" id="recurrenceUntilWrapper" style="<?= $endsOn === 'date' ? '' : 'display:none' ?>">
              <label class="form-label">Until</label>
              <input type="date" class="form-control" name="recurrence_until" value="<?= htmlspecialchars($event['recurrence_until'] ?? '') ?>">
            </div>
            <div class="mt-3" id="recurrenceCountWrapper" style="<?= $endsOn === 'count' ? '' : 'display:none' ?>">
              <label class="form-label">Occurrences</label>
              <input type="number" class="form-control" name="recurrence_count" min="1" value="<?= htmlspecialchars($event['recurrence_count'] ?? '') ?>">
            </div>
          </div>
        </div>
      </div>
      <div class="mt-4 d-flex justify-content-between">
        <button type="button" class="btn btn-primary" onclick="window.location.href='/admin/calendar/events'">Cancel</button>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Create Event' ?></button>
      </div>
    </form>
  </div>
</div>

<script>
  (function () {
    const recurrenceType = document.getElementById('recurrenceType');
    const details = document.getElementById('recurrenceDetails');
    const weeklyDays = document.getElementById('weeklyDays');
    const endsOn = document.getElementById('recurrenceEndsOn');
    const untilWrapper = document.getElementById('recurrenceUntilWrapper');
    const countWrapper = document.getElementById('recurrenceCountWrapper');
    const monthlyOptions = document.getElementById('monthlyOptions');
    const yearlyOptions = document.getElementById('yearlyOptions');
    const recurrenceDetails = document.getElementById('recurrenceDetails');
    const allDayCheckbox = document.getElementById('allDayCheckbox');
    const startInput = document.querySelector('input[name="start_at"]');
    const endInput = document.querySelector('input[name="end_at"]');
    const formEl = document.querySelector('form[action*="calendar/events"]') || document.querySelector('form');

    function setSection(section, show) {
      if (!section) return;
      section.style.display = show ? '' : 'none';
      section.querySelectorAll('input, select').forEach((el) => {
        el.disabled = !show;
      });
    }

    function updateRecurrenceUI() {
      if (!recurrenceType) {
        return;
      }
      const type = recurrenceType.value;
      setSection(details, type !== 'none');
      setSection(weeklyDays, type === 'weekly');
      setSection(monthlyOptions, type === 'monthly');
      setSection(yearlyOptions, type === 'yearly');
    }

    function updateEndsOnUI() {
      if (!endsOn) {
        return;
      }
      const value = endsOn.value;
      setSection(untilWrapper, value === 'date');
      setSection(countWrapper, value === 'count');
    }

    function pad(value) {
      return value.toString().padStart(2, '0');
    }

    function setDateWithTime(input, hour, minute) {
      if (!input) return;
      const current = input.value;
      let datePart = '';
      if (current && current.includes('T')) {
        datePart = current.split('T')[0];
      } else if (current && current.length >= 10) {
        datePart = current.slice(0, 10);
      }
      if (!datePart) {
        const today = new Date();
        datePart = `${today.getFullYear()}-${pad(today.getMonth() + 1)}-${pad(today.getDate())}`;
      }
      input.value = `${datePart}T${pad(hour)}:${pad(minute)}`;
    }

    function clearDateTime(input) {
      if (!input) return;
      input.value = '';
    }

    function formatLocalForInput(date) {
      if (!date) return '';
      const y = date.getFullYear();
      const m = pad(date.getMonth() + 1);
      const d = pad(date.getDate());
      const h = pad(date.getHours());
      const i = pad(date.getMinutes());
      return `${y}-${m}-${d}T${h}:${i}`;
    }

    function parseLocal(input) {
      if (!input || !input.value) return null;
      const dt = new Date(input.value);
      return Number.isNaN(dt.getTime()) ? null : dt;
    }

    function syncAllDay() {
      if (!allDayCheckbox || !startInput || !endInput) return;
      if (allDayCheckbox.checked) {
        setDateWithTime(startInput, 0, 0);
        setDateWithTime(endInput, 23, 59);
      } else {
        clearDateTime(startInput);
        clearDateTime(endInput);
      }
    }

    function syncEndDefault() {
      const start = parseLocal(startInput);
      if (!start || !endInput) return;
      const end = parseLocal(endInput);
      if (!end || end < start) {
        const newEnd = new Date(start.getTime() + 60 * 60 * 1000);
        endInput.value = formatLocalForInput(newEnd);
      }
    }

    function enforceEndNotBeforeStart(event) {
      const start = parseLocal(startInput);
      const end = parseLocal(endInput);
      if (start && end && end < start) {
        event.preventDefault();
        alert('End date/time must be the same as or after the start date/time.');
        return false;
      }
      return true;
    }

    if (allDayCheckbox) {
      allDayCheckbox.addEventListener('change', syncAllDay);
      // Ensure values are normalized on initial load for saved all-day events.
      if (allDayCheckbox.checked) {
        syncAllDay();
      }
    }

    if (startInput) {
      startInput.addEventListener('change', syncEndDefault);
    }

    if (formEl) {
      formEl.addEventListener('submit', enforceEndNotBeforeStart);
    }

    if (recurrenceType) {
      recurrenceType.addEventListener('change', updateRecurrenceUI);
    }
    if (endsOn) {
      endsOn.addEventListener('change', updateEndsOnUI);
    }

    updateRecurrenceUI();
    updateEndsOnUI();
    syncEndDefault();
  })();
</script>
