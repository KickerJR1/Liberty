<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
if (!empty($carouselSlides)): ?>
  <div class="container mb-3 d-flex justify-content-between align-items-center">
    <h2 class="display-5 fw-bold mb-0">Announcements</h2>
    <?php if (!empty($canEditAnnouncements)): ?>
      <a class="btn btn-outline-primary" href="/admin/home-carousel">
        <i class="bi bi-pencil-square"></i> Edit Announcements
      </a>
    <?php endif; ?>
  </div>
  <div class="container-fluid px-0 home-carousel-wrapper mb-4">
    <div id="homeCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel">
      <div class="carousel-indicators">
        <?php foreach ($carouselSlides as $index => $slide): ?>
          <button type="button"
                  data-bs-target="#homeCarousel"
                  data-bs-slide-to="<?= $index ?>"
                  class="<?= $index === 0 ? 'active' : '' ?>"
                  aria-label="Slide <?= $index + 1 ?>"></button>
        <?php endforeach; ?>
      </div>
      <div class="carousel-inner">
        <?php foreach ($carouselSlides as $index => $slide): ?>
          <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
            <div class="carousel-img" style="background-image:url('<?= htmlspecialchars($slide['image_path']) ?>');"></div>
            <div class="carousel-caption d-flex flex-column justify-content-center align-items-start text-start">
              <?php if (!empty($slide['title'])): ?>
                <h2 class="display-5 fw-bold"><?= htmlspecialchars($slide['title']) ?></h2>
              <?php endif; ?>
              <?php if (!empty($slide['caption'])): ?>
                <p class="lead"><?= htmlspecialchars($slide['caption']) ?></p>
              <?php endif; ?>
              <?php if (!empty($slide['button_label']) && !empty($slide['button_url'])): ?>
                <div class="carousel-btn-wrapper">
                  <a class="btn btn-light btn-lg" href="<?= htmlspecialchars($slide['button_url']) ?>">
                    <?= htmlspecialchars($slide['button_label']) ?>
                  </a>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <button class="carousel-control-prev" type="button" data-bs-target="#homeCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Previous</span>
      </button>
      <button class="carousel-control-next" type="button" data-bs-target="#homeCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Next</span>
      </button>
    </div>
  </div>
<?php endif; ?>

<div class="container mb-4 text-center">
  <button class="btn btn-outline-primary btn-lg" data-bs-toggle="modal" data-bs-target="#prayerRequestModal">
    <i class="bi bi-journal-medical me-1"></i> Request Prayer
  </button>
</div>

<?php
  $sectionBgColor = $welcomeBlock['section_bg_color'] ?? '#f8f9fa';
  $leftShape = $welcomeBlock['left_photo_shape'] ?? 'rounded';
  $rightShape = $welcomeBlock['right_photo_shape'] ?? 'rounded';
  $leftCaptionBg = $welcomeBlock['left_caption_bg_color'] ?? '#000000';
  $leftCaptionText = $welcomeBlock['left_caption_text_color'] ?? '#ffffff';
  $rightCaptionBg = $welcomeBlock['right_caption_bg_color'] ?? '#000000';
  $rightCaptionText = $welcomeBlock['right_caption_text_color'] ?? '#ffffff';
  $leftCaptionFont = $welcomeBlock['left_caption_font'] ?? 'inherit';
  $rightCaptionFont = $welcomeBlock['right_caption_font'] ?? 'inherit';
?>
<?php if (!empty($welcomeBlock['body_text'])): ?>
  <?php if (!empty($canEditPastor)): ?>
    <div class="container d-flex justify-content-end mb-2">
      <a class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2" href="/admin/home-intro">
        <i class="bi bi-pencil-square"></i>
        <span>Edit Pastor Information</span>
      </a>
    </div>
  <?php endif; ?>
  <section class="home-invite-band py-5" style="background: <?= htmlspecialchars($sectionBgColor) ?>;">
    <div class="container-fluid px-0">
      <div class="row g-0 align-items-stretch text-center text-md-start">
        <div class="col-lg-3 col-md-5">
          <div class="band-photo photo-shape-<?= htmlspecialchars($leftShape) ?>">
            <img src="<?= htmlspecialchars($welcomeBlock['left_image_path']) ?>" alt="<?= htmlspecialchars($welcomeBlock['left_caption']) ?>">
            <div class="band-caption"
                 style="background: <?= htmlspecialchars($leftCaptionBg) ?>;
                        color: <?= htmlspecialchars($leftCaptionText) ?>;
                        font-family: <?= htmlspecialchars($leftCaptionFont, ENT_QUOTES) ?>;">
              <?= htmlspecialchars($welcomeBlock['left_caption']) ?>
            </div>
          </div>
        </div>
        <div class="col-lg-6 col-md-7 d-flex align-items-center">
          <div class="p-4 p-xl-5 w-100">
            <p class="lead mb-0"><?= nl2br(htmlspecialchars($welcomeBlock['body_text'])) ?></p>
          </div>
        </div>
        <div class="col-lg-3 col-md-5">
          <div class="band-photo photo-shape-<?= htmlspecialchars($rightShape) ?>">
            <img src="<?= htmlspecialchars($welcomeBlock['right_image_path']) ?>" alt="<?= htmlspecialchars($welcomeBlock['right_caption']) ?>">
            <div class="band-caption"
                 style="background: <?= htmlspecialchars($rightCaptionBg) ?>;
                        color: <?= htmlspecialchars($rightCaptionText) ?>;
                        font-family: <?= htmlspecialchars($rightCaptionFont, ENT_QUOTES) ?>;">
              <?= htmlspecialchars($welcomeBlock['right_caption']) ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
<?php endif; ?>

<div class="modal fade" id="prayerRequestModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Prayer Request</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="alert d-none" data-prayer-alert></div>
        <form data-prayer-form>
          <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <div class="mb-3">
            <label class="form-label">Your Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Email (optional)</label>
              <input type="email" name="email" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone (optional)</label>
              <input type="text" name="phone" class="form-control">
            </div>
          </div>
          <div class="mt-3">
            <label class="form-label">Prayer Request</label>
            <textarea name="request" class="form-control" rows="4" required></textarea>
          </div>
          <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button class="btn btn-primary" data-prayer-submit>Send Request</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  (function () {
    const modalEl = document.getElementById('prayerRequestModal');
    if (!modalEl) {
      return;
    }
    const form = modalEl.querySelector('[data-prayer-form]');
    const alertBox = modalEl.querySelector('[data-prayer-alert]');
    const submitBtn = modalEl.querySelector('[data-prayer-submit]');
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      alertBox.classList.add('d-none');
      alertBox.classList.remove('alert-success', 'alert-danger');
      submitBtn.disabled = true;

      const formData = new FormData(form);
      const payload = {};
      formData.forEach((value, key) => {
        payload[key] = value;
      });

      fetch('/prayer-requests', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': window.csrfToken || formData.get('_token')
        },
        body: JSON.stringify(payload)
      })
        .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
        .then(({ ok, data }) => {
          submitBtn.disabled = false;
          alertBox.classList.remove('d-none');
          if (ok) {
            alertBox.classList.add('alert-success');
            alertBox.textContent = 'Thank you. Your request has been received.';
            form.reset();
            const modal = bootstrap.Modal.getInstance(modalEl);
            setTimeout(() => modal?.hide(), 1000);
          } else {
            alertBox.classList.add('alert-danger');
            alertBox.textContent = data?.error ?? 'Unable to send your request right now.';
          }
        })
        .catch(() => {
          submitBtn.disabled = false;
          alertBox.classList.remove('d-none');
          alertBox.classList.add('alert-danger');
          alertBox.textContent = 'Unable to submit your request right now.';
        });
    });
  })();
</script>

<div class="mt-5">
  <div class="row align-items-center g-4">
    <div class="<?= !empty($showStats) ? 'col-lg-7' : 'col-lg-12' ?>">
      <h2 class="fw-bold mb-3">Stay Connected With Liberty Baptist</h2>
      <p class="text-muted mb-4">
        Reach out to our pastoral team, request prayer, or log in for member resources.
      </p>
      <div class="d-flex flex-wrap gap-3">
        <?php if (empty($isAuthenticated)): ?>
          <a href="/login" class="btn btn-primary btn-lg">
            Member Login
          </a>
        <?php endif; ?>
        <button class="btn btn-outline-secondary btn-lg"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#homeContactForm"
                aria-expanded="<?= !empty($contactErrors) || !empty($contactSuccess) ? 'true' : 'false' ?>"
                aria-controls="homeContactForm">
          Contact Us
        </button>
      </div>
    </div>
  </div>
</div>

<div class="collapse mt-4 <?= (!empty($contactErrors) || !empty($contactSuccess)) ? 'show' : '' ?>" id="homeContactForm">
  <div class="card shadow-sm">
    <div class="card-body">
      <h5 class="card-title">Send Us a Message</h5>
      <p class="text-muted mb-3">Use this form to reach the pastoral or secretary team. Fields marked with * are required.</p>
      <?php if (!empty($contactErrors)): ?>
        <div class="alert alert-danger">
          <ul class="mb-0 ps-3">
            <?php foreach ($contactErrors as $err): ?>
              <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php elseif (!empty($contactSuccess)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($contactSuccess) ?></div>
      <?php endif; ?>
      <form method="POST" id="contactForm" novalidate>
        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <input type="hidden" name="contact_form" value="1">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">First Name *</label>
            <input type="text"
                   name="first_name"
                   class="form-control contact-input"
                   data-required="true"
                   value="<?= htmlspecialchars($contactInput['first_name'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Last Name *</label>
            <input type="text"
                   name="last_name"
                   class="form-control contact-input"
                   data-required="true"
                   value="<?= htmlspecialchars($contactInput['last_name'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email"
                   name="email"
                   class="form-control contact-input contact-email-phone"
                   value="<?= htmlspecialchars($contactInput['email'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Phone Number</label>
            <input type="text"
                   name="phone"
                   class="form-control contact-input contact-email-phone"
                   value="<?= htmlspecialchars($contactInput['phone'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label">Message *</label>
            <textarea name="message"
                      rows="4"
                      class="form-control contact-input"
                      data-required="true"><?= htmlspecialchars($contactInput['message'] ?? '') ?></textarea>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3">
          <small class="text-muted">Either an email address or a phone number is required so we can respond.</small>
          <button class="btn btn-primary" id="contactSubmitBtn" disabled>Send Contact Request</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if (!empty($showStats)): ?>
  <div class="row mt-5">
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Quick Stats</h5>
          <?php
            $quickStatsData = $stats;
            $quickStatsClosable = false;
            include view_path('partials/quick-stats.php');
          ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php
  $carouselBtnBg = $siteButtonBackground ?? '#0d6efd';
  $carouselIconColor = $siteButtonFontColor ?? '#ffffff';
  $carouselIconColorEncoded = rawurlencode($carouselIconColor);
?>
<style>
  .home-carousel-wrapper .carousel,
  .home-carousel-wrapper .carousel-item {
    min-height: 420px;
  }
  .home-carousel-wrapper .carousel-img {
    width: 100%;
    height: 420px;
    background-size: cover;
    background-position: center;
  }
  @media (min-width: 992px) {
    .home-carousel-wrapper .carousel,
    .home-carousel-wrapper .carousel-img {
      min-height: 520px;
      height: 520px;
    }
  }
  .home-carousel-wrapper .carousel-caption {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    padding: 0;
    background: linear-gradient(90deg, rgba(0,0,0,0.65), rgba(0,0,0,0.1));
    color: #fff;
    display: block;
  }
  .home-carousel-wrapper .carousel-caption h2 {
    position: absolute;
    top: 20px;
    left: 2.5rem;
    right: 2.5rem;
    margin: 0;
  }
  .home-carousel-wrapper .carousel-caption p.lead {
    position: absolute;
    left: 2.5rem;
    right: 2.5rem;
    top: 80px;
    margin: 0;
  }
  .home-carousel-wrapper .carousel-btn-wrapper {
    position: absolute;
    left: 50%;
    bottom: 40px;
    transform: translateX(-50%);
    width: auto;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 0.75rem;
  }
  .home-carousel-wrapper .carousel-control-prev-icon,
  .home-carousel-wrapper .carousel-control-next-icon {
    background-color: var(--site-btn-bg, <?= htmlspecialchars($carouselBtnBg) ?>) !important;
    border-radius: 50%;
    width: 3rem;
    height: 3rem;
    background-size: 40% 40%;
    background-position: center;
    background-repeat: no-repeat;
    filter: none;
    opacity: 1;
  }
  .home-carousel-wrapper .carousel-control-prev-icon {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='<?= $carouselIconColorEncoded ?>' viewBox='0 0 16 16'%3e%3cpath d='M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0z'/%3e%3c/svg%3e") !important;
  }
  .home-carousel-wrapper .carousel-control-next-icon {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='<?= $carouselIconColorEncoded ?>' viewBox='0 0 16 16'%3e%3cpath d='M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z'/%3e%3c/svg%3e") !important;
  }
  .home-invite-band {
    border-radius: 20px;
    overflow: hidden;
  }
  .home-invite-band .band-photo {
    position: relative;
    height: 100%;
    text-align: center;
    padding: 1.5rem 0;
  }
  .home-invite-band .band-photo img {
    width: 60%;
    height: auto;
    object-fit: cover;
    min-height: 0;
    max-width: 320px;
  }
  .home-invite-band .photo-shape-rounded img {
    border-radius: 16px;
  }
  .home-invite-band .photo-shape-circle img {
    border-radius: 50%;
  }
  .home-invite-band .band-caption {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    padding: 0.75rem 1rem;
    background: rgba(0, 0, 0, 0.65);
    color: #fff;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-align: center;
  }
</style>

<script>
  (function () {
    const form = document.getElementById('contactForm');
    if (!form) {
      return;
    }
    const inputs = form.querySelectorAll('.contact-input');
    const emailOrPhone = form.querySelectorAll('.contact-email-phone');
    const submitBtn = document.getElementById('contactSubmitBtn');

    function validate() {
      let valid = true;
      inputs.forEach(input => {
        if (input.dataset.required === 'true' && input.value.trim() === '') {
          valid = false;
        }
      });
      let contactProvided = false;
      emailOrPhone.forEach(input => {
        if (input.value.trim() !== '') {
          contactProvided = true;
        }
      });
      if (!contactProvided) {
        valid = false;
      }
      submitBtn.disabled = !valid;
    }

    inputs.forEach(input => input.addEventListener('input', validate));
    validate();
  })();
</script>
