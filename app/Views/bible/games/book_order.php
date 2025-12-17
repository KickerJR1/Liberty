<?php
?>
<div class="py-4">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0">Book Order</h3>
    <div class="d-flex gap-2">
      <?php if (!empty($isManager)): ?>
        <a href="/bible/adventures/book-order/admin" class="btn btn-outline-primary btn-sm">Manage</a>
        <a href="/bible/adventures/book-order/results" class="btn btn-outline-primary btn-sm">Results</a>
      <?php endif; ?>
      <a href="/bible/adventures" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>
  </div>

  <div id="bookOrderError" class="alert alert-danger d-none"></div>

  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
          <h5 class="card-title mb-1">Choose a Level</h5>
          <div class="alert alert-info mb-2">
            New here? Pick Level 1 to begin. Drag the books into order, submit, and a perfect score unlocks the next level. You can always replay completed levels.
          </div>
          <p class="text-muted mb-0">Select a level below to start or replay.</p>
        </div>
        <button id="startButton" class="btn btn-primary btn-lg" type="button" disabled>
          Start Selected Level
        </button>
      </div>

      <div class="cards-container">
        <ul class="cards" style="--items: <?= max(count($configs), 1) ?>;">
          <li class="level-label"><span>LEVEL</span></li>
          <?php foreach ($configs as $idx => $config): ?>
            <?php $order = (int)($config['_level_num'] ?? ($idx + 1)); ?>
            <li style="--i: <?= $idx ?>;">
              <input
                type="radio"
                id="item-<?= (int)$config['id'] ?>"
                name="gallery-item"
                class="level-radio"
                data-config-id="<?= (int)$config['id'] ?>"
                data-order="<?= $order ?>"
                data-scope="<?= htmlspecialchars($config['testament_scope']) ?>"
                data-min="<?= (int)$config['min_books'] ?>"
                data-max="<?= (int)$config['max_books'] ?>"
                data-timer="<?= $config['time_limit_seconds'] !== null ? (int)$config['time_limit_seconds'] : '' ?>"
                data-hints="<?= (int)$config['hints_enabled'] ?>"
                <?= $idx === 0 ? 'checked' : '' ?>
              >
              <label for="item-<?= (int)$config['id'] ?>"><?= $order ?></label>
              <h2><?= htmlspecialchars($config['name']) ?></h2>
              <p>
                Scope: <?= htmlspecialchars($config['testament_scope']) ?> |
                Books: <?= (int)$config['min_books'] ?>-<?= (int)$config['max_books'] ?> |
                <?= $config['time_limit_seconds'] ? (int)$config['time_limit_seconds'] . 's timer' : 'No timer' ?>
              </p>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="row g-3 mt-4" id="configDetails" style="display:none;">
        <div class="col-md-6">
          <div class="border rounded p-3 h-100">
            <h6 class="fw-semibold mb-2" id="cfgName"></h6>
            <div id="cfgLevel" style="display:none;"></div>
            <p class="text-muted mb-1" id="cfgScope"></p>
            <p class="text-muted mb-1" id="cfgBooks"></p>
            <p class="text-muted mb-0" id="cfgTimer"></p>
          </div>
        </div>
        <div class="col-md-6">
          <div class="border rounded p-3 h-100">
            <h6 class="fw-semibold mb-2">Hints</h6>
            <p class="mb-0 text-muted" id="cfgHints"></p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div id="boModal" class="bo-modal d-none">
    <div class="bo-modal__backdrop"></div>
    <div class="bo-modal__card shadow">
      <div id="gamePanel" style="display:none;">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <div>
            <h5 class="card-title mb-1" id="gameTitle">Round</h5>
            <div class="text-muted small" id="gameMeta"></div>
          </div>
          <div class="d-flex align-items-center gap-3">
            <div class="fw-semibold">Time: <span id="timer">--</span></div>
            <button class="btn btn-success btn-sm" id="submitBtn" disabled>Submit</button>
          </div>
        </div>
        <div class="alert alert-info py-2 mb-3">
          Drag items to reorder them. The top item should be the first book in the scope you selected.
        </div>
        <div id="bookList" class="d-flex flex-wrap gap-2"></div>
      </div>

      <div id="resultsPanel" style="display:none;">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h5 class="card-title mb-0">Results</h5>
          <span class="badge bg-primary" id="scoreBadge"></span>
        </div>
        <div class="mb-2 text-muted small" id="resultMeta"></div>
        <div id="resultMessage" class="mb-3"></div>
        <div id="answerKey" class="small mb-3"></div>
        <div class="text-end">
          <button type="button" class="btn btn-outline-secondary" id="closeResults">Close</button>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
/* Base reset for radios */
input[type="radio"] {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border-width: 0;
}

.cards-container {
  --base-rotation: 0deg;
  --full-circle: 360deg;
  --radius: 220px;
  --duration: 200ms;
  --cards-container-size: calc(var(--radius) * 2);
  --cards-container-padding: 1.5rem;
  --label-offset: calc(var(--radius) * -1 - 0.75rem);
  --label-size: 28px;
  --label-color: #666;
  --label-color-hover: #0d6efd;
  --label-line-h: 0;
  --label-line-h-current: 1.5rem;
  --label-dot-size: 8px;
  --title-top: 1.5rem;
  --title-offset-y: 20px;
  --info-top: 4.5rem;
  --info-width: min(80%, 480px);
  --info-offset-y: 20px;
  position: relative;
  margin: 0 auto;
  width: var(--cards-container-size);
  max-width: min(90vw, 520px);
  height: var(--cards-container-size);
  padding: var(--cards-container-padding);
}

.cards {
  position: absolute;
  inset: var(--cards-container-padding);
  aspect-ratio: 1;
  border-radius: 50%;
  border: 1px solid #e3e6eb;
  transition: transform 0.3s ease-in-out var(--duration);
  list-style: none;
}

.cards .level-label {
  position: absolute;
  top: calc(var(--title-top) + 150px);
  left: 50%;
  transform: translate(-50%, 0);
  font-size: 30px;
  font-weight: bold;
  color: #0d6efd;
  pointer-events: none;
}

.cards li {
  position: absolute;
  inset: 0;
  transform-origin: center;
  display: grid;
  place-content: center;
  transform: rotate(calc(var(--i) * 360deg / var(--items)));
  pointer-events: none;
}

.cards li > label {
  position: absolute;
  inset: 0;
  margin: auto;
  transform: translateY(var(--label-offset)) rotate(calc((var(--i) * -1 * 360deg) / var(--items)));
  width: var(--label-size);
  height: var(--label-size);
  cursor: pointer;
  pointer-events: initial;
  text-align: center;
  color: var(--label-color);
  font-size: 0.9rem;
  transition: var(--duration) ease-in-out;
}
.cards li > label::before {
  content: '';
  position: absolute;
  top: var(--cards-container-padding);
  left: 50%;
  translate: -50% 0;
  width: var(--label-dot-size);
  height: var(--label-dot-size);
  border-radius: 50%;
  background-color: var(--label-color);
  transition: background-color var(--duration) ease-in-out;
}
.cards li > label::after {
  content: '';
  position: absolute;
  top: 100%;
  left: 50%;
  translate: -50% 5px;
  width: 2px;
  height: var(--label-line-h);
  background-color: #0d6efd;
  transition: height 300ms ease-in-out var(--label-line-delay,0ms);
}
.cards li > label:hover {
  color: var(--label-color-hover);
}

.cards > li > h2,
.cards > li > p {
  position: absolute;
  left: 50%;
  text-align: center;
  transform: translate(-50%, 0) rotate(calc((var(--i) * -1 * 360deg) / var(--items)));
  transform-origin: center;
}
.cards > li > h2 {
  top: calc(var(--title-top) + 20px);
  opacity: var(--title-opacity,0);
  translate: 0 var(--title-offset-y);
  transition: var(--duration) ease-in-out var(--title-delay,0ms);
}
.cards > li > p {
  top: calc(var(--info-top) + 100px);
  margin: 0 auto;
  width: var(--info-width);
  z-index: 2;
  font-size: 0.9rem;
  text-align: left;
  opacity: var(--info-opacity,0);
  transition: var(--duration) ease-in-out var(--info-delay,0ms);
}

li:has(input:checked) {
  --label-color: var(--label-color-hover);
  --label-line-h: var(--label-line-h-current);
  --label-line-delay: calc(var(--duration) * 2);
  --title-opacity: 1;
  --title-offset-y: 0;
  --title-delay: calc(var(--duration) * 3);
  --info-opacity: 1;
  --info-offset-y: 0;
  --info-delay: calc(var(--duration) * 4);
}

.cards:has(input:checked) {
  /* keep circle upright; no rotation */
  transform: rotate(0deg);
}
.cards:has(li:nth-child(1)>input:checked) { --index: 0; }
.cards:has(li:nth-child(2)>input:checked) { --index: 1; }
.cards:has(li:nth-child(3)>input:checked) { --index: 2; }
.cards:has(li:nth-child(4)>input:checked) { --index: 3; }
.cards:has(li:nth-child(5)>input:checked) { --index: 4; }
.cards:has(li:nth-child(6)>input:checked) { --index: 5; }
.cards:has(li:nth-child(7)>input:checked) { --index: 6; }
.cards:has(li:nth-child(8)>input:checked) { --index: 7; }
.cards:has(li:nth-child(9)>input:checked) { --index: 8; }
.cards:has(li:nth-child(10)>input:checked) { --index: 9; }
.cards:has(li:nth-child(11)>input:checked) { --index: 10; }
.cards:has(li:nth-child(12)>input:checked) { --index: 11; }
.cards:has(li:nth-child(13)>input:checked) { --index: 12; }
.cards:has(li:nth-child(14)>input:checked) { --index: 13; }
.cards:has(li:nth-child(15)>input:checked) { --index: 14; }
.cards:has(li:nth-child(16)>input:checked) { --index: 15; }
.cards:has(li:nth-child(17)>input:checked) { --index: 16; }
.cards:has(li:nth-child(18)>input:checked) { --index: 17; }
.cards:has(li:nth-child(19)>input:checked) { --index: 18; }
.cards:has(li:nth-child(20)>input:checked) { --index: 19; }
.cards:has(li:nth-child(21)>input:checked) { --index: 20; }
.cards:has(li:nth-child(22)>input:checked) { --index: 21; }
.cards:has(li:nth-child(23)>input:checked) { --index: 22; }
.cards:has(li:nth-child(24)>input:checked) { --index: 23; }
.cards:has(li:nth-child(25)>input:checked) { --index: 24; }
.cards:has(li:nth-child(26)>input:checked) { --index: 25; }

.draggable-card {
  display: inline-block;
  padding: 10px 14px;
  background: #f4f7fb;
  border: 2px solid #0d6efd;
  border-radius: 10px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.06);
  cursor: grab;
  min-width: 90px;
  text-align: center;
}
.draggable-card:active { cursor: grabbing; }

.bo-modal {
  position: fixed;
  inset: 0;
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding-top: 3rem;
  z-index: 1050;
}
.bo-modal.d-none { display: none; }
.bo-modal__backdrop {
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,0.35);
}
.bo-modal__card {
  position: relative;
  background: #fff;
  border-radius: 12px;
  padding: 1.5rem;
  max-width: 720px;
  width: min(94vw, 720px);
  z-index: 1;
}
</style>

<script>
(function() {
  const radios = document.querySelectorAll('.level-radio');
  const startButton = document.getElementById('startButton');
  const bookOrderError = document.getElementById('bookOrderError');
  const configDetails = document.getElementById('configDetails');
  const cfgName = document.getElementById('cfgName');
  const cfgScope = document.getElementById('cfgScope');
  const cfgBooks = document.getElementById('cfgBooks');
  const cfgTimer = document.getElementById('cfgTimer');
  const cfgHints = document.getElementById('cfgHints');
  const cfgLevel = document.getElementById('cfgLevel');

  const gamePanel = document.getElementById('gamePanel');
  const resultsPanel = document.getElementById('resultsPanel');
  const bookList = document.getElementById('bookList');
  const timerEl = document.getElementById('timer');
  const submitBtn = document.getElementById('submitBtn');
  const gameTitle = document.getElementById('gameTitle');
  const gameMeta = document.getElementById('gameMeta');
  const scoreBadge = document.getElementById('scoreBadge');
  const resultMeta = document.getElementById('resultMeta');
  const resultMessage = document.getElementById('resultMessage');
  const answerKey = document.getElementById('answerKey');
  const modal = document.getElementById('boModal');
  const closeResults = document.getElementById('closeResults');

  let selectedConfigId = null;
  let roundId = null;
  let timeLimit = null;
  let timerInterval = null;
  let startedAt = null;
  let totalBooks = 0;
  const congratsLines = [
    "Great job staying the course!",
    "Your dedication shines!",
    "Step by step, you are growing stronger!",
    "You are on a roll - keep going!",
    "Wonderful focus - well done!",
    "You finished with courage!",
    "Your effort honors God's Word!",
    "You are building a solid foundation!",
    "Faithful work - keep pressing on!",
    "You are gaining wisdom each round!"
  ];
  const encouragementLines = [
    "Keep going - every attempt plants a seed.",
    "Progress comes with practice; you are on the way.",
    "God's love holds you as you learn.",
    "You are building strength - step by step.",
    "Stay encouraged; growth takes time.",
    "Each try shapes your memory and heart.",
    "Faithfulness matters more than speed.",
    "You are closer than you think - press on.",
    "Learning is a journey; you are moving forward.",
    "You are loved and supported - keep trying."
  ];
  const scriptures = [
    "Let us not become weary in doing good. (Gal 6:9)",
    "Be strong and courageous; God is with you. (Josh 1:9)",
    "I can do all things through Christ. (Phil 4:13)",
    "Run with perseverance the race marked out. (Heb 12:1)",
    "The Lord is my strength and my shield. (Ps 28:7)"
  ];

  function clearError() {
    bookOrderError.textContent = '';
    bookOrderError.classList.add('d-none');
  }
  function showError(msg) {
    bookOrderError.textContent = msg;
    bookOrderError.classList.remove('d-none');
  }

  radios.forEach((radio, idx) => {
    radio.addEventListener('change', () => {
      if (radio.checked) {
        selectConfig(radio);
        updateVisibleWindow();
      }
    });
    // auto select first checked
    if (idx === 0 && radio.checked) {
      selectConfig(radio);
    }
  });
  // initial visibility window
  updateVisibleWindow();

  startButton.addEventListener('click', () => {
    if (!selectedConfigId) return;
    startGame(selectedConfigId);
  });

  function selectConfig(radio) {
    selectedConfigId = parseInt(radio.dataset.configId, 10);
    loadDetailsFromRadio(radio);
    startButton.disabled = false;
    updateVisibleWindow();
  }

  function loadDetailsFromRadio(radio) {
    const scope = radio.dataset.scope || '';
    const min = radio.dataset.min || '';
    const max = radio.dataset.max || '';
    const timer = radio.dataset.timer ? `${radio.dataset.timer}s` : 'No timer';
    const hints = radio.dataset.hints === '1' ? 'Hints enabled' : 'Hints disabled';
    const levelNum = radio.dataset.order || '';
    const nameText = radio.nextElementSibling?.nextElementSibling?.textContent || '';
    cfgLevel.textContent = 'Level';
    cfgName.textContent = nameText;
    cfgScope.textContent = scope;
    cfgBooks.textContent = `${min}-${max} books`;
    cfgTimer.textContent = timer;
    cfgHints.textContent = hints;
    configDetails.style.display = 'flex';
  }

  function startGame(configId) {
    clearError();
    resetResults();
    resultsPanel.style.display = 'none';
    gamePanel.style.display = 'block';
    modal.classList.remove('d-none');
    fetch('/games/book-order/start', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ config_id: parseInt(configId, 10) })
    })
    .then(async r => {
      const maybeJson = await r.json().catch(() => null);
      if (!r.ok) {
        const msg = maybeJson?.error || `Start failed (${r.status})`;
        throw new Error(msg);
      }
      return maybeJson;
    })
    .then(data => {
      if (data.error) {
        showError(data.error);
        return;
      }
      roundId = data.round_id;
      timeLimit = data.time_limit_seconds;
      totalBooks = data.total_books || 0;
      renderBooks(data.books || []);
      startedAt = Date.now();
      showGame(data);
      startTimer();
    })
    .catch(err => showError(err.message || 'Unable to start the game right now.'));
  }

  submitBtn.addEventListener('click', () => submitGame(false));

  let draggingEl = null;

  function renderBooks(books) {
    bookList.innerHTML = '';
    books.forEach(b => {
      const div = document.createElement('div');
      div.className = 'draggable-card';
      div.textContent = b.name;
      div.dataset.bookId = b.id;
      div.draggable = true;
      div.addEventListener('dragstart', handleDragStart);
      div.addEventListener('dragover', handleDragOverCard);
      div.addEventListener('drop', handleDropOnCard);
      div.addEventListener('dragend', handleDragEnd);
      bookList.appendChild(div);
    });
    bookList.addEventListener('dragover', handleDragOverContainer);
    bookList.addEventListener('drop', handleDropOnContainer);
  }

  function handleDragStart(e) {
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', e.target.dataset.bookId);
    draggingEl = e.target;
    e.target.classList.add('opacity-50');
  }
  function handleDragOverCard(e) {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
  }
  function handleDropOnCard(e) {
    e.preventDefault();
    const draggedId = e.dataTransfer.getData('text/plain');
    const target = e.currentTarget;
    const dragged = [...bookList.children].find(li => li.dataset.bookId === draggedId);
    if (!dragged || dragged === target) return;
    bookList.insertBefore(dragged, target);
    dragged.classList.remove('opacity-50');
  }

  function handleDragOverContainer(e) {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
  }

  function handleDropOnContainer(e) {
    e.preventDefault();
    const draggedId = e.dataTransfer.getData('text/plain');
    const dragged = [...bookList.children].find(li => li.dataset.bookId === draggedId);
    if (!dragged) return;
    bookList.appendChild(dragged);
    dragged.classList.remove('opacity-50');
  }

  function handleDragEnd() {
    if (draggingEl) {
      draggingEl.classList.remove('opacity-50');
    }
    draggingEl = null;
  }

  function startTimer() {
    submitBtn.disabled = false;
    clearInterval(timerInterval);
    updateTimer();
    timerInterval = setInterval(updateTimer, 1000);
  }

  function updateTimer() {
    if (!startedAt) return;
    const elapsed = Math.floor((Date.now() - startedAt) / 1000);
    if (timeLimit) {
      const remaining = Math.max(0, timeLimit - elapsed);
      timerEl.textContent = remaining + 's';
      if (remaining <= 0) {
        clearInterval(timerInterval);
        submitGame(true);
      }
    } else {
      timerEl.textContent = elapsed + 's';
    }
  }

  function orderedIds() {
    return [...bookList.children].map(li => parseInt(li.dataset.bookId, 10));
  }

  function submitGame(fromTimeout) {
    if (!roundId) return;
    submitBtn.disabled = true;
    clearInterval(timerInterval);
    fetch('/games/book-order/submit', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        round_id: roundId,
        ordered_book_ids: orderedIds(),
        hints_used: 0
      })
    })
    .then(async r => {
      const maybeJson = await r.json().catch(() => null);
      if (!r.ok) {
        const msg = maybeJson?.error || `Submit failed (${r.status})`;
        throw new Error(msg);
      }
      return maybeJson;
    })
    .then(data => {
      if (data.error) {
        showError(data.error);
        submitBtn.disabled = false;
        return;
      }
      showResults(data, fromTimeout);
    })
    .catch(err => {
      showError(err.message || 'Unable to submit right now.');
      submitBtn.disabled = false;
    });
  }

  function showGame(data) {
    resultsPanel.style.display = 'none';
    gamePanel.style.display = 'block';
    gameTitle.textContent = 'Round started';
    const tl = data.time_limit_seconds ? `${data.time_limit_seconds}s limit` : 'No timer';
    gameMeta.textContent = `${data.total_books} books - ${tl}`;
  }

  function showResults(data, timedOut) {
    gamePanel.style.display = 'none';
    resultsPanel.style.display = 'block';
    scoreBadge.textContent = `Score: ${data.score}`;
    resultMeta.textContent = `Correct: ${data.correct_positions}/${data.total_books} - Time: ${data.time_taken_seconds}s`;
    if (data.is_perfect) {
      const msg = congratsLines[Math.floor(Math.random() * congratsLines.length)];
      resultMessage.innerHTML = `<div class="alert alert-success mb-2">${msg}</div>`;
    } else {
      let msg = encouragementLines[Math.floor(Math.random() * encouragementLines.length)];
      if (Math.random() < 0.35) {
        msg += ' ' + scriptures[Math.floor(Math.random() * scriptures.length)];
      }
      resultMessage.innerHTML = `<div class="alert alert-info mb-2">${msg}</div>`;
    }
    answerKey.innerHTML = '<strong>Correct Order:</strong> ' + (data.correct_order || []).map(b => b.name).join(' - ');
  }

  function resetResults() {
    scoreBadge.textContent = '';
    resultMeta.textContent = '';
    resultMessage.innerHTML = '';
    answerKey.innerHTML = '';
  }

  if (closeResults) {
    closeResults.addEventListener('click', () => {
      modal.classList.add('d-none');
      resultsPanel.style.display = 'none';
      gamePanel.style.display = 'none';
      roundId = null;
      resetResults();
      bookList.innerHTML = '';
      timerEl.textContent = '--';
      submitBtn.disabled = true;
    });
  }

  function updateVisibleWindow() {
    const all = Array.from(document.querySelectorAll('.cards li'));
    const checked = document.querySelector('.cards input:checked');
    if (!checked) return;
    const currentIdx = all.findIndex(li => li.contains(checked));
    const windowSize = 5;
    const total = all.length;
    all.forEach((li, idx) => {
      const diff = Math.min(Math.abs(idx - currentIdx), total - Math.abs(idx - currentIdx));
      if (diff <= windowSize) {
        li.style.display = '';
      } else {
        li.style.display = 'none';
      }
    });
  }

})();
</script>


