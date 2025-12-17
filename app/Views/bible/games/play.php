<?php
?>
<div class="py-4">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0">Play: <?= htmlspecialchars(ucfirst(str_replace('-', ' ', $mode))) ?></h3>
    <a href="/bible/adventures" class="btn btn-outline-secondary btn-sm">Back to Bible Adventures</a>
  </div>

  <?php if (empty($groupId)): ?>
    <div class="alert alert-warning">Select your Bible Game Group on your profile page to play.</div>
  <?php endif; ?>

  <?php if (empty($assignment)): ?>
    <div class="alert alert-info">No verse assignment found for your group this week. Ask a teacher to set one.</div>
  <?php else: ?>
    <?php
      $bookName = '';
      foreach ($books as $b) {
        if ((int)$b['id'] === (int)$assignment['verse_book_id']) {
          $bookName = $b['name'];
          break;
        }
      }
      $ref = $bookName . ' ' . (int)$assignment['verse_chapter'] . ':' . (int)$assignment['verse_start_verse'];
      if (!empty($assignment['verse_end_verse']) && (int)$assignment['verse_end_verse'] !== (int)$assignment['verse_start_verse']) {
        $ref .= '-' . (int)$assignment['verse_end_verse'];
      }
    ?>
    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h5 class="card-title mb-2"><?= htmlspecialchars($ref) ?></h5>
                <div class="text-muted mb-2">Group: <?= htmlspecialchars($assignment['group_name'] ?? '') ?> | Week: <?= htmlspecialchars($assignment['week_start']) ?> - <?= htmlspecialchars($assignment['week_end']) ?></div>
        <div class="border rounded p-3 bg-light <?= in_array($mode, ['reconstruct', 'reference-match', 'fill-blanks']) ? 'd-none' : '' ?>" id="verseReveal"><?= nl2br(htmlspecialchars($assignment['verse_text'] ?? '')) ?></div>
      </div>
    </div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <?php if ($mode === 'fill-blanks'): ?>
        <h5 class="card-title">Fill-in-the-Blanks Challenge</h5>
        <p class="text-muted small">Type the missing words. Score is based on accuracy and speed.</p>
        <div id="fillBlanksContainer" class="mb-3"></div>
        <div class="d-flex gap-2">
          <button class="btn btn-primary btn-sm" id="fillBlanksSubmit">Submit</button>
          <button class="btn btn-outline-secondary btn-sm" id="fillBlanksRetry">Retry</button>
          <span class="ms-auto" id="fillBlanksStatus" aria-live="polite"></span>
        </div>
      <?php elseif ($mode === 'reconstruct'): ?>
        <h5 class="card-title">Verse Reconstruction Puzzle</h5>
        <p class="text-muted small">Click tiles to build the verse in order. Score is based on correct order and speed.</p>
        <div class="mb-2">
          <div class="fw-semibold">Your Answer:</div>
          <div id="reconstructAnswer" class="border rounded p-2 min-vh-50" style="min-height:80px;"></div>
        </div>
        <div class="mb-2">
          <div class="fw-semibold">Word Bank:</div>
          <div id="reconstructBank" class="d-flex flex-wrap gap-2"></div>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-primary btn-sm" id="reconstructSubmit">Submit</button>
          <button class="btn btn-outline-secondary btn-sm" id="reconstructRetry">Retry</button>
          <span class="ms-auto" id="reconstructStatus" aria-live="polite"></span>
        </div>
      <?php elseif ($mode === 'reference-match'): ?>
        <h5 class="card-title">Verse Reference Match</h5>
        <p class="text-muted small">Pick the verse text that matches the reference.</p>
        <div class="fw-semibold mb-1">Reference: <?= htmlspecialchars($ref) ?></div>
        <div id="refMatchPrompt" class="fw-semibold mb-2"></div>
        <div id="refMatchOptions" class="list-group mb-3"></div>
        <div class="d-flex gap-2">
          <button class="btn btn-primary btn-sm" id="refMatchSubmit">Submit</button>
          <button class="btn btn-outline-secondary btn-sm" id="refMatchRetry">New Round</button>
          <span class="ms-auto" id="refMatchStatus" aria-live="polite"></span>
        </div>
      <?php else: ?>
        <div class="alert alert-warning">Unknown mode.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="modal fade" id="congratsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Great job!</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="congratsBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Keep Going</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="encourageModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Almost there!</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p id="encourageBody" class="mb-2"></p>
        <div class="border rounded p-2 bg-light small" id="encourageVerse"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Try Again</button>
      </div>
    </div>
  </div>
</div>

<script>
(() => {
  const mode = <?= json_encode($mode) ?>;
  const verseText = <?= json_encode($assignment['verse_text'] ?? '') ?>;
  const originalVerse = <?= json_encode($assignment['verse_text'] ?? '') ?>;
  const assignmentId = <?= (int)($assignment['id'] ?? 0) ?>;
  const csrf = <?= json_encode($csrfToken ?? ($_SESSION['_token'] ?? '')) ?>;
  if (!verseText || !assignmentId) return;

  const cleaned = verseText.replace(/[.,!?;:()\"']/g, '');
  const words = cleaned.split(/\s+/).filter(Boolean);
  const startTime = () => performance.now();
  const elapsedMs = (t0) => Math.round(performance.now() - t0);
  const congratsMessages = [
    'Awesome workâ€”you nailed it!',
    'Youâ€™re on fire! Keep it up!',
    'Great job! That was perfect.',
    'Fantastic! You remembered every word.',
    'Boom! Verse mastered.',
    'Youâ€™re crushing itâ€”well done!',
    'Spot on! Keep that momentum.',
    'Brilliant recallâ€”high five!',
    'Excellent! You got it exactly right.',
    'Way to go! You rebuilt it flawlessly.',
    'Nice! Your memory is sharp.',
    'Wonderful jobâ€”keep shining!',
    'Superb! Youâ€™re unstoppable.',
    'Yes! You nailed that verse.',
    'Outstanding! Perfect order.',
    'Great memory! That was smooth.',
    'You did it! Celebrate this win.',
    'Bravo! That was spot on.',
    'Well doneâ€”keep the streak alive!',
    'Impressive! Youâ€™re a verse pro.',
    'Excellent recallâ€”keep going!',
    'You crushed that challenge!',
    'Amazing! Youâ€™re dialed in.',
    'Perfect! You got every word.',
    'Sweet victory! Keep practicing.',
    'Brilliant! Youâ€™re in the zone.',
    'Excellent focusâ€”nailed it!',
    'Terrific! Verse locked in.',
    'Youâ€™re unstoppableâ€”great job!',
    'That was flawlessâ€”congrats!',
    'Incredible recallâ€”so good!',
    'Shining brightâ€”verse mastered!',
    'You smashed itâ€”well done!',
    'Legendary memoryâ€”awesome!',
    'Rockstar moveâ€”perfect order!',
    'Champ statusâ€”great work!',
    'You aced itâ€”keep rolling!',
    'Superstar! Verse perfection.',
    'Gold medal performance!',
    'Youâ€™re flyingâ€”great job!',
    'Epic winâ€”verse on point!',
    'Bravo, that was superb!',
    'Marvelous! You crushed it.',
    'Sparkling successâ€”nice!',
    'Top-notch! Verse secured.',
    'Heroic memoryâ€”fantastic!',
    'Splendid jobâ€”keep it up!',
    'Phenomenal! Verse mastery.',
    'High fiveâ€”you owned it!',
    'Brilliantly doneâ€”great job!',
    'Extraordinary recallâ€”wow!',
    'Cheering for youâ€”perfect!',
    'Victory dance timeâ€”you won!'
  ];
  const encourageMessages = [
    'Not quite, but youâ€™re so closeâ€”give it another shot!',
    'Almost there! Shake it off and try again.',
    'Good effortâ€”one more try will do it!',
    'Close call! Youâ€™ve got this next time.',
    'Donâ€™t worry, youâ€™re learning fastâ€”go again!',
    'Nice try! A little tweak and youâ€™ll nail it.',
    'Youâ€™re on the right trackâ€”try once more!',
    'Keep your chin upâ€”youâ€™re nearly there!',
    'Mistakes happenâ€”use this to get even better!',
    'So close! Letâ€™s give it another whirl.',
    'Donâ€™t sweat itâ€”every attempt makes you stronger.',
    'Almost perfect! Reset and conquer.',
    'Keep goingâ€”youâ€™re building a rock-solid memory.',
    'That was a valiant tryâ€”letâ€™s go again!',
    'Youâ€™ve got the heartâ€”now letâ€™s get the order.',
    'Shake off the missâ€”victory is next!',
    'Not this time, but youâ€™re improvingâ€”try again!',
    'Heads up! You can crack this verse.',
    'Itâ€™s okay to missâ€”just means youâ€™re trying hard.',
    'Stay upbeatâ€”success is right ahead.',
    'A tiny miss, but a huge opportunityâ€”go again!',
    'Almost hit the markâ€”reset and triumph.',
    'Close! One more pass and youâ€™ll own it.',
    'Wrong order, right spiritâ€”try once more.',
    'Keep smilingâ€”youâ€™re getting better each try.',
    'Setback? Nahâ€”just a setup for a comeback!',
    'Deep breathâ€”youâ€™ll line it up next time.',
    'Nice hustle! Letâ€™s give it another go.',
    'Youâ€™re learning the verseâ€”keep pressing on.',
    'A small slip, but a big leap aheadâ€”retry!',
    'Courage! Youâ€™re closer than you think.',
    'Not quite, but your effort is awesomeâ€”try again.',
    'Missed it, but your memory muscles are growing!',
    'Oops, reset and you'll get it right.',
    'Nearly there! One more run.',
    'Progress over perfectionâ€”go again!',
    'Wrong this time, but right attitudeâ€”retry!',
    'Every try countsâ€”letâ€™s line it up again.',
    'Little stumble, big comebackâ€”go for it.',
    'That was closeâ€”now finish strong.',
    'Keep that energyâ€”next attempt will shine.',
    'Youâ€™re building masteryâ€”one more attempt!',
    'Misstep? No worriesâ€”reset and win.',
    'Youâ€™re doing greatâ€”letâ€™s fix it and go again.',
    'Almost nailed itâ€”one more try!',
    'Donâ€™t give upâ€”youâ€™re learning fast.',
    'Youâ€™ve got the verseâ€”just a bit more practice.',
    'Wrong answer, right spiritâ€”try once more.',
    'Close! Letâ€™s nail it on the next go.',
    'One miss wonâ€™t stop youâ€”try again!',
    'Keep goingâ€”victory is around the corner.'
  ];
  const congratsModalEl = document.getElementById('congratsModal');
  const congratsBody = document.getElementById('congratsBody');
  const encourageModalEl = document.getElementById('encourageModal');
  const encourageBody = document.getElementById('encourageBody');
  const encourageVerse = document.getElementById('encourageVerse');

  function showCongrats(callback) {
    if (!congratsModalEl || !congratsBody) return callback?.();
    const msg = congratsMessages[Math.floor(Math.random() * congratsMessages.length)];
    congratsBody.textContent = msg;
    if (window.bootstrap && bootstrap.Modal) {
      const modal = bootstrap.Modal.getOrCreateInstance(congratsModalEl);
      modal.show();
      congratsModalEl.addEventListener('hidden.bs.modal', () => callback && callback(), { once: true });
    } else if (callback) {
      callback();
    }
  }

  function showEncouragement(callback) {
    if (!encourageModalEl || !encourageBody || !encourageVerse) return callback?.();
    const msg = encourageMessages[Math.floor(Math.random() * encourageMessages.length)];
    encourageBody.textContent = msg + ' (That attempt was incorrect.)';
    encourageVerse.textContent = originalVerse || 'No verse text available.';
    if (window.bootstrap && bootstrap.Modal) {
      const modal = bootstrap.Modal.getOrCreateInstance(encourageModalEl);
      modal.show();
      encourageModalEl.addEventListener('hidden.bs.modal', () => callback && callback(), { once: true });
    } else if (callback) {
      callback();
    }
  }

  function postAttempt(payload) {
    return fetch('/bible/adventures/attempt', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.assign(payload, {_token: csrf}))
    }).then(r => r.json()).catch(() => ({}));
  }

  // Fill-in-the-Blanks
  if (mode === 'fill-blanks') {
    const container = document.getElementById('fillBlanksContainer');
    const submitBtn = document.getElementById('fillBlanksSubmit');
    const retryBtn = document.getElementById('fillBlanksRetry');
    const status = document.getElementById('fillBlanksStatus');
    let blanks = [];
    let t0 = startTime();
    let stage = 'single'; // single blanks then multi
    let remainingSingles = words.map((_, i) => i);
    let multiCount = 2;

    const resetProgress = () => {
      stage = 'single';
      remainingSingles = words.map((_, i) => i);
      multiCount = 2;
      render();
    };

    function pickSingleIndex() {
      if (!remainingSingles.length) return null;
      const i = Math.floor(Math.random() * remainingSingles.length);
      return remainingSingles[i];
    }

    function pickMultiIndices(count) {
      const indices = Array.from({length: words.length}, (_, i) => i);
      indices.sort(() => Math.random() - 0.5);
      return indices.slice(0, Math.min(count, words.length));
    }

    function render() {
      t0 = startTime();
      container.innerHTML = '';
      blanks = [];
      let blankIdxs = [];
      if (stage === 'single') {
        const idx = pickSingleIndex();
        if (idx !== null) {
          blankIdxs = [idx];
        } else {
          stage = 'multi';
          multiCount = 2;
          blankIdxs = pickMultiIndices(multiCount);
        }
      } else {
        blankIdxs = pickMultiIndices(multiCount);
      }
      const blankSet = new Set(blankIdxs);
      words.forEach((w, idx) => {
        if (blankSet.has(idx)) {
          const input = document.createElement('input');
          input.className = 'form-control form-control-sm d-inline-block';
          input.style.width = Math.max(60, w.length * 10) + 'px';
          input.setAttribute('data-idx', idx);
          blanks.push({idx, word: w, input});
          container.appendChild(input);
        } else {
          const span = document.createElement('span');
          span.className = 'me-1';
          span.textContent = w + ' ';
          container.appendChild(span);
        }
        container.appendChild(document.createTextNode(' '));
      });
      status.textContent = '';
    }

    function evaluate() {
      let correct = 0;
      blanks.forEach(b => {
        const val = (b.input.value || '').trim();
        if (val.localeCompare(b.word, undefined, {sensitivity: 'base'}) === 0) {
          correct++;
          b.input.classList.remove('is-invalid');
          b.input.classList.add('is-valid');
        } else {
          b.input.classList.remove('is-valid');
          b.input.classList.add('is-invalid');
        }
      });
      const accuracy = blanks.length - (correct / blanks.length) * 100 : 100;
      const score = Math.round(accuracy);
      const timeMs = elapsedMs(t0);
      const missed = blanks.filter(b => b.input.classList.contains('is-invalid')).map(b => b.word);
      status.textContent = `Score ${score}, Accuracy ${accuracy.toFixed(1)}%, Time ${timeMs}ms`;
      postAttempt({
        assignment_id: assignmentId,
        mode: 'fill-blanks',
        score,
        accuracy_pct: accuracy,
        time_ms: timeMs,
        detail_json: {missed}
      });

      if (missed.length === 0) {
        showCongrats(resetProgress);
        // advance difficulty after reset
        if (stage === 'single') {
          const finishedIndex = blanks[0]?.idx;
          if (finishedIndex !== undefined) {
            remainingSingles = remainingSingles.filter(i => i !== finishedIndex);
          }
          if (!remainingSingles.length) {
            stage = 'multi';
            multiCount = 2;
          }
        } else if (multiCount < words.length) {
          multiCount = Math.min(multiCount + 1, words.length);
        }
      } else {
        showEncouragement(resetProgress);
      }
    }

    submitBtn?.addEventListener('click', evaluate);
    retryBtn?.addEventListener('click', resetProgress);
    render();
  }

  // Reconstruction
  if (mode === 'reconstruct') {
    const bank = document.getElementById('reconstructBank');
    const answer = document.getElementById('reconstructAnswer');
    const submitBtn = document.getElementById('reconstructSubmit');
    const retryBtn = document.getElementById('reconstructRetry');
    const status = document.getElementById('reconstructStatus');
    const verseReveal = document.getElementById('verseReveal');
    const congratsModalEl = document.getElementById('congratsModal');
    const congratsBody = document.getElementById('congratsBody');
    const encourageModalEl = document.getElementById('encourageModal');
    const encourageBody = document.getElementById('encourageBody');
    const encourageVerse = document.getElementById('encourageVerse');

    function showCongrats() {
      if (!congratsModalEl || !congratsBody) return;
      const msg = congratsMessages[Math.floor(Math.random() * congratsMessages.length)];
      congratsBody.textContent = msg;
      if (window.bootstrap && bootstrap.Modal) {
        const modal = bootstrap.Modal.getOrCreateInstance(congratsModalEl);
        modal.show();
        congratsModalEl.addEventListener('hidden.bs.modal', () => {
          if (verseReveal) verseReveal.classList.add('d-none');
          render();
        }, { once: true });
      }
    }

    function showEncouragement() {
      if (!encourageModalEl || !encourageBody || !encourageVerse) return;
      const msg = encourageMessages[Math.floor(Math.random() * encourageMessages.length)];
      encourageBody.textContent = msg + ' (That attempt was incorrect.)';
      encourageVerse.textContent = originalVerse || 'No verse text available.';
      if (window.bootstrap && bootstrap.Modal) {
        const modal = bootstrap.Modal.getOrCreateInstance(encourageModalEl);
        modal.show();
        encourageModalEl.addEventListener('hidden.bs.modal', () => {
          if (verseReveal) verseReveal.classList.add('d-none');
          render();
        }, { once: true });
      }
    }
    let t0 = startTime();

    function shuffle(arr) {
      return arr.map(v => [Math.random(), v]).sort((a,b)=>a[0]-b[0]).map(v=>v[1]);
    }

    function render() {
      t0 = startTime();
      bank.innerHTML = '';
      answer.innerHTML = '';
      const tiles = shuffle(words);
      tiles.forEach(w => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-outline-secondary btn-sm';
        btn.textContent = w;
        btn.addEventListener('click', () => {
          btn.remove();
          const span = document.createElement('span');
          span.className = 'badge bg-primary me-1';
          span.textContent = w;
          span.addEventListener('click', () => {
            span.remove();
            bank.appendChild(btn);
          });
          answer.appendChild(span);
        });
        bank.appendChild(btn);
      });
    }

    function evaluate() {
      const chosen = Array.from(answer.querySelectorAll('span')).map(s => s.textContent || '');
      const correctCount = chosen.filter((w, idx) => w === words[idx]).length;
      const accuracy = words.length - (correctCount / words.length) * 100 : 0;
      const score = Math.round(accuracy);
      const timeMs = elapsedMs(t0);
      status.textContent = `Score ${score}, Accuracy ${accuracy.toFixed(1)}%, Time ${timeMs}ms`;
      postAttempt({
        assignment_id: assignmentId,
        mode: 'reconstruct',
        score,
        accuracy_pct: accuracy,
        time_ms: timeMs,
        detail_json: {answer: chosen}
      });
      if (verseReveal) {
        verseReveal.classList.remove('d-none');
      }
      if (accuracy === 100) {
        showCongrats();
      } else {
        showEncouragement();
      }
    }

    submitBtn?.addEventListener('click', evaluate);
    retryBtn?.addEventListener('click', () => {
      if (verseReveal) verseReveal.classList.add('d-none');
      render();
    });
    render();
  }

  // Reference Match
  if (mode === 'reference-match') {
    const prompt = document.getElementById('refMatchPrompt');
    const list = document.getElementById('refMatchOptions');
    const submitBtn = document.getElementById('refMatchSubmit');
    const retryBtn = document.getElementById('refMatchRetry');
    const status = document.getElementById('refMatchStatus');
    const refVerseReveal = document.getElementById('verseReveal');
    let selected = null;
    let t0 = startTime();

    function makeDecoy(text) {
      const parts = text.split(/\s+/).filter(Boolean);
      return shuffle(parts).join(' ');
    }
    function shuffle(arr) {
      return arr.map(v => [Math.random(), v]).sort((a,b)=>a[0]-b[0]).map(v=>v[1]);
    }

    function render() {
      t0 = startTime();
      selected = null;
      list.innerHTML = '';
      prompt.textContent = 'Select the correct text for this reference.';
      const options = [
        {text: verseText, correct: true},
        {text: makeDecoy(verseText), correct: false},
        {text: makeDecoy(verseText), correct: false},
      ];
      shuffle(options).forEach((opt, idx) => {
        const a = document.createElement('button');
        a.type = 'button';
        a.className = 'list-group-item list-group-item-action';
        a.textContent = opt.text;
        a.addEventListener('click', () => {
          selected = opt;
          Array.from(list.children).forEach(c => c.classList.remove('active'));
          a.classList.add('active');
        });
        list.appendChild(a);
      });
    }

    function evaluate() {
      if (!selected) {
        status.textContent = 'Select an option.';
        return;
      }
      const correct = selected.correct - 1 : 0;
      const accuracy = correct * 100;
      const score = accuracy;
      const timeMs = elapsedMs(t0);
      status.textContent = `${selected.correct - 'Correct' : 'Incorrect'} - Score ${score}, Time ${timeMs}ms`;
      postAttempt({
        assignment_id: assignmentId,
        mode: 'reference-match',
        score,
        accuracy_pct: accuracy,
        time_ms: timeMs,
        detail_json: {selected: selected.text}
      });
      const resetRound = () => {
        if (refVerseReveal) refVerseReveal.classList.add('d-none');
        render();
      };
      if (accuracy === 100) {
        showCongrats(resetRound);
      } else {
        showEncouragement(resetRound);
      }
    }

    submitBtn?.addEventListener('click', evaluate);
    retryBtn?.addEventListener('click', render);
    render();
  }
})();
</script>


