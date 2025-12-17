<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for builder.
 */
$mode = $mode ?? 'create';
$form = $form ?? [];
$pages = $pages ?? [];
$fields = $fields ?? [];
$acl = $acl ?? [];
$notifications = $notifications ?? [];
$roles = $roles ?? [];
$success = $success ?? '';
$action = $mode === 'edit'
    ? '/admin/forms/' . (int)($form['id'] ?? 0) . '/update'
    : '/admin/forms';
?>
<div class="container py-5">
  <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4 gap-3">
    <div>
      <h2 class="fw-bold mb-1"><?= $mode === 'edit' ? 'Edit Form' : 'Create Form' ?></h2>
      <p class="text-muted mb-0">Build multi-page forms, configure notifications, and publish.</p>
    </div>
    <div class="d-flex gap-2">
      <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#builderHelpModal">
        <i class="bi bi-question-circle"></i> Builder tips
      </button>
      <a class="btn btn-outline-secondary" href="/admin/forms"><i class="bi bi-arrow-left"></i> Back to list</a>
      <?php if ($mode === 'edit'): ?>
        <a class="btn btn-outline-primary" target="_blank" href="/forms/<?= htmlspecialchars($form['slug'] ?? '') ?>">
          <i class="bi bi-box-arrow-up-right"></i> Preview
        </a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <form method="POST" action="<?= htmlspecialchars($action) ?>" id="builderForm" novalidate>
    <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="definition_json" id="definition_json">

  <div class="row g-3 mb-3">
    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h6 class="mb-3">Access Control</h6>
          <div class="table-responsive" style="max-height:180px; overflow:auto;">
            <table class="table table-sm align-middle mb-0">
              <thead>
              <tr>
                <th>Role</th>
                <th class="text-center">View</th>
                <th class="text-center">Submit</th>
                <th class="text-center">Manage</th>
              </tr>
              </thead>
              <tbody>
              <?php
              $aclIndex = [];
              foreach ($acl as $entry) {
                $aclIndex[$entry['role_id']][$entry['permission']] = true;
              }
              ?>
              <?php foreach ($roles as $role): ?>
                <tr>
                  <td class="small"><?= htmlspecialchars($role['name']) ?></td>
                  <?php foreach (['view','submit','manage'] as $perm): ?>
                    <?php $checked = !empty($aclIndex[$role['id']][$perm]); ?>
                    <td class="text-center">
                      <input type="checkbox"
                             class="form-check-input"
                             name="acl[<?= (int)$role['id'] ?>][]"
                             value="<?= $perm ?>"
                             <?= $checked ? 'checked' : '' ?>>
                    </td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0">AI Assistant <span class="badge bg-info text-dark">Beta</span></h6>
          </div>
          <div class="mb-2">
            <label class="form-label" for="ai_description">Describe your form</label>
            <textarea class="form-control form-control-sm" id="ai_description" rows="3" placeholder="Example: Volunteer signup collecting contact, skills, dates."></textarea>
          </div>
          <button class="btn btn-outline-primary w-100 btn-sm" type="button" id="aiSuggestBtn">
            <i class="bi bi-magic"></i> Suggest fields
          </button>
          <div class="small text-muted pt-2">Suggestions can be edited before saving.</div>
        </div>
      </div>
    </div>
  </div>
<!--
  <div class="row g-3 mb-3">
    <div class="col-lg-3">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h6 class="mb-3">Styling</h6>
          <div class="mb-2">
            <label class="form-label" for="form_theme">Theme</label>
            <input type="text" class="form-control form-control-sm" id="form_theme" value="<?= htmlspecialchars($form['theme'] ?? '') ?>" placeholder="e.g. light, minimal">
          </div>
          <div class="mb-2">
            <label class="form-label" for="form_css">Custom CSS</label>
            <textarea class="form-control form-control-sm" id="form_css" rows="3" placeholder=".form-page { padding: 1rem; }"><?= htmlspecialchars($form['custom_css'] ?? '') ?></textarea>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-3"></div>
  </div>
   -->

  <div class="row g-4">
      <div class="col-lg-12">
        <div class="card shadow-sm mb-4">
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-8">
                <label class="form-label fw-semibold" for="form_name">Form Name</label>
                <input type="text" class="form-control" id="form_name" required value="<?= htmlspecialchars($form['name'] ?? '') ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold" for="form_status">Status</label>
                <select id="form_status" class="form-select">
                  <?php
                  $status = $form['status'] ?? 'draft';
                  ?>
                  <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                  <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
                  <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
                </select>
              </div>
              <div class="col-md-8">
                <label class="form-label fw-semibold" for="form_slug">Slug</label>
                <input type="text" class="form-control" id="form_slug" value="<?= htmlspecialchars($form['slug'] ?? '') ?>" placeholder="example-form">
                <div class="form-text">URL will be /forms/&lt;slug&gt;</div>
              </div>
              <div class="col-md-12">
                <label class="form-label fw-semibold" for="form_description">Description</label>
                <textarea class="form-control" id="form_description" rows="2"><?= htmlspecialchars($form['description'] ?? '') ?></textarea>
              </div>
            </div>
          </div>
          <div class="card-footer bg-light d-flex flex-wrap gap-3">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="form_public" <?= !empty($form['is_public']) ? 'checked' : '' ?>>
              <label class="form-check-label" for="form_public">Public (no login required)</label>
            </div>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="form_require_login" <?= !empty($form['require_login']) ? 'checked' : '' ?>>
              <label class="form-check-label" for="form_require_login">Require login</label>
            </div>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="form_captcha" <?= !empty($form['captcha_enabled']) ? 'checked' : '' ?>>
              <label class="form-check-label" for="form_captcha">Captcha</label>
            </div>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="form_multi_page" <?= !empty($form['multi_page']) ? 'checked' : '' ?>>
              <label class="form-check-label" for="form_multi_page">Multi-page</label>
            </div>
          </div>
        </div>

        <div class="card shadow-sm mb-4">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div>
                <h5 class="mb-0">Form Pages</h5>
                <small class="text-muted">Set page titles and ordering.</small>
              </div>
              <button class="btn btn-sm btn-outline-primary" type="button" id="addPageBtn"><i class="bi bi-plus-circle"></i> Add Page</button>
            </div>
            <div id="pagesContainer" class="d-flex flex-column gap-2"></div>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-lg-6 d-flex flex-column" id="panelsCol">
            <div class="card shadow-sm" id="previewCard">
              <div class="card-body py-3">
                <div class="d-flex justify-content-between align-items-center mb-3 panel-drag-handle">
                  <div>
                    <h5 class="mb-0">Live Preview</h5>
                    <small class="text-muted">Updates as you edit. Uses your custom CSS.</small>
                  </div>
                  <button class="btn btn-sm btn-outline-secondary panel-pin" type="button" data-panel="preview"><i class="bi bi-arrows-move"></i> Float</button>
                </div>
                <div id="previewWrapper" class="border rounded p-3 bg-light">
                  <style id="previewCustomCss"></style>
                  <div class="d-flex justify-content-center">
                    <div id="previewContainer" class="form-preview" style="transform: scale(0.9); transform-origin: top center; width: 111%; max-width: 720px;"></div>
                  </div>
                </div>
                <div class="text-muted small mt-2">Tip: Drag fields inside the preview to reorder them.</div>
              </div>
            </div>
            <div class="card shadow-sm mt-3" id="notificationsCard">
              <div class="card-body py-3 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-3 panel-drag-handle">
                  <div>                                   
                    <h5 class="mb-0">Notifications</h5>
                    <small class="text-muted">Who should be notified?</small>
                  </div>
                  <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-secondary panel-pin" type="button" data-panel="notifications"><i class="bi bi-arrows-move"></i></button>
                    <button class="btn btn-sm btn-outline-primary" type="button" id="addNotificationBtn"><i class="bi bi-plus-circle"></i></button>
                  </div>
                </div>
                <div id="notificationsContainer" class="d-flex flex-column gap-2"></div>
              </div>
            </div>
                    
            <div class="card shadow-sm mt-3" id="stylingCard">
              <div class="card-body py-3">
                <div class="d-flex justify-content-between align-items-center mb-2 panel-drag-handle">
                  <h6 class="mb-0">Styling</h6>
                  <button class="btn btn-sm btn-outline-secondary panel-pin" type="button" data-panel="styling"><i class="bi bi-arrows-move"></i></button>
                </div>
                <div class="mb-2">
                  <label class="form-label" for="form_theme">Theme</label>
                  <input type="text" class="form-control form-control-sm" id="form_theme" value="<?= htmlspecialchars($form['theme'] ?? '') ?>" placeholder="e.g. light, minimal">
                </div>
                <div>
                  <label class="form-label" for="form_css">Custom CSS</label>
                  <textarea class="form-control form-control-sm" id="form_css" rows="3" placeholder=".form-page { padding: 1rem; }"><?= htmlspecialchars($form['custom_css'] ?? '') ?></textarea>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-6" id="fieldPaletteCol">
            <div class="card shadow-sm h-100">
              <div class="card-body py-3 d-flex flex-column h-100">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                  <div>
                    <h5 class="mb-0">Field Palette</h5>
                    <small class="text-muted">Add and arrange fields.</small>
                  </div>
                  <div class="d-flex gap-2">
                    <select id="new_field_type" class="form-select form-select-sm" style="width: 150px;">
                      <option value="text">Text</option>
                      <option value="email">Email</option>
                      <option value="phone">Phone</option>
                      <option value="textarea">Textarea</option>
                      <option value="select">Select</option>
                      <option value="checkbox">Checkbox</option>
                      <option value="radio">Radio</option>
                      <option value="number">Number</option>
                      <option value="date">Date</option>
                      <option value="text_block">Text Block</option>
                      <option value="repeatable_list">Repeatable List</option>
                    </select>
                    <button class="btn btn-sm btn-primary" type="button" id="addFieldBtn"><i class="bi bi-plus-circle"></i> Add</button>
                  </div>
                </div>
                <div id="fieldsContainer" class="d-flex flex-column gap-2 mt-1 flex-grow-1" style="overflow: auto;"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
  </div>

    <div class="mt-4 d-flex justify-content-end">
      <button class="btn btn-success btn-lg px-4" type="submit">
        <i class="bi bi-save"></i> Save Form
      </button>
    </div>
  </form>
</div>

<div class="modal fade" id="builderHelpModal" tabindex="-1" aria-labelledby="builderHelpModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="builderHelpModalLabel">Form Builder Tips</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6">
            <h6 class="fw-bold">Layout & pages</h6>
            <ul class="mb-3">
              <li>Use multiple pages for long forms; keep each page focused.</li>
              <li>Group related fields with shared CSS classes (e.g. <code>row</code> + <code>col-md-6</code>).</li>
              <li>Put required fields first; mark optional ones in help text.</li>
            </ul>
            <h6 class="fw-bold">Field design</h6>
            <ul class="mb-0">
              <li>Prefer radios/checkboxes over free text when choices are finite.</li>
              <li>Use placeholders for short hints; use help text for longer guidance.</li>
              <li>Set validation min/max to block obvious mistakes (length, numbers).</li>
            </ul>
          </div>
          <div class="col-md-6">
            <h6 class="fw-bold">Styling</h6>
            <ul class="mb-3">
              <li>Theme: set a simple keyword (e.g. â€œlightâ€, â€œcardâ€) to remind editors of intent.</li>
              <li>Custom CSS applies to the public form; target <code>.form-page</code> and your field classes.</li>
              <li>Spacing example: <code>.form-page { padding: 1.5rem; background:#f8f9fa; }</code></li>
            </ul>
            <h6 class="fw-bold">Notifications & tokens</h6>
            <ul class="mb-0">
              <li>Use placeholders in email subject/body: <code>{{field_name}}</code>, <code>{{form.name}}</code>, <code>{{submitted_at}}</code>.</li>
              <li>Notify roles for internal alerts; set recipient email for direct delivery.</li>
            </ul>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<template id="fieldRowTemplate">
  <div class="border rounded p-2 field-row">
    <div class="d-flex align-items-center justify-content-between mb-2">
      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-light text-dark order-badge">#</span>
        <strong class="field-label-preview small">Field</strong>
      </div>
      <div class="btn-group btn-group-sm">
        <button type="button" class="btn btn-outline-secondary move-up" title="Move up"><i class="bi bi-arrow-up"></i></button>
        <button type="button" class="btn btn-outline-secondary move-down" title="Move down"><i class="bi bi-arrow-down"></i></button>
        <button type="button" class="btn btn-outline-danger remove-field" title="Remove"><i class="bi bi-trash"></i></button>
      </div>
    </div>
    <div class="row g-2">
      <div class="col-md-6">
        <label class="form-label fw-semibold small text-dark">Label</label>
        <input type="text" class="form-control form-control-sm field-label" placeholder="Field label" style="background:#f5f7fb; color:#0d6efd; font-weight:700;">
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold small">Name (slug)</label>
        <input type="text" class="form-control form-control-sm field-name" placeholder="field_name">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold small">Type</label>
        <select class="form-select form-select-sm field-type">
          <option value="text">Text</option>
          <option value="email">Email</option>
          <option value="phone">Phone</option>
          <option value="textarea">Textarea</option>
          <option value="select">Select</option>
          <option value="checkbox">Checkbox</option>
          <option value="radio">Radio</option>
          <option value="number">Number</option>
          <option value="date">Date</option>
          <option value="text_block">Text Block</option>
          <option value="repeatable_list">Repeatable List</option>
        </select>
      </div>
      <div class="col-md-3 placeholder-wrap">
        <label class="form-label fw-semibold small">Placeholder</label>
        <input type="text" class="form-control form-control-sm field-placeholder">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold small">Width</label>
        <select class="form-select form-select-sm field-width">
          <option value="col-12">Full (12)</option>
          <option value="col-md-6">Half (6)</option>
          <option value="col-md-4">Third (4)</option>
          <option value="col-md-3">Quarter (3)</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold small">Page #</label>
        <input type="number" class="form-control form-control-sm field-page" min="1" value="1">
      </div>
      <div class="col-md-8 options-container">
        <label class="form-label fw-semibold small">Options (comma separated)</label>
        <input type="text" class="form-control form-control-sm field-options" placeholder="Option A, Option B">
      </div>
      <div class="col-md-4 d-flex align-items-center gap-2 required-wrap">
        <div class="form-check mt-4">
          <input class="form-check-input field-required" type="checkbox" id="req">
          <label class="form-check-label small" for="req">Required</label>
        </div>
      </div>
      <div class="col-md-8">
        <label class="form-label fw-semibold small">Help text</label>
        <input type="text" class="form-control form-control-sm field-help" placeholder="Shown under the field">
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold small">CSS class</label>
        <input type="text" class="form-control form-control-sm field-class" placeholder="e.g. col-md-6">
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold small">Min length</label>
        <input type="number" min="0" class="form-control form-control-sm field-minlen">
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold small">Max length</label>
        <input type="number" min="0" class="form-control form-control-sm field-maxlen">
      </div>
      <div class="col-12 repeatable-container d-none">
        <div class="row g-2">
          <div class="col-md-4">
            <label class="form-label fw-semibold small">Item label</label>
            <input type="text" class="form-control form-control-sm repeatable-item-label" placeholder="e.g. Item">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold small">Item placeholder</label>
            <input type="text" class="form-control form-control-sm repeatable-item-placeholder" placeholder="Describe the item">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold small">Add button label</label>
            <input type="text" class="form-control form-control-sm repeatable-add-label" placeholder="Add item">
          </div>
        </div>
        <div class="form-text mt-1">End users can add multiple entries within this one field.</div>
      </div>
      <div class="col-12 text-block-container d-none">
        <label class="form-label fw-semibold small">Rich text block</label>
        <div class="btn-group btn-group-sm mb-2 text-block-toolbar" role="group" aria-label="Text formatting">
          <button type="button" class="btn btn-outline-secondary" data-cmd="bold"><strong>B</strong></button>
          <button type="button" class="btn btn-outline-secondary" data-cmd="italic"><em>I</em></button>
          <button type="button" class="btn btn-outline-secondary" data-cmd="underline"><u>U</u></button>
          <button type="button" class="btn btn-outline-secondary" data-cmd="insertUnorderedList"><i class="bi bi-list-ul"></i></button>
          <button type="button" class="btn btn-outline-secondary" data-cmd="createLink"><i class="bi bi-link-45deg"></i></button>
          <button type="button" class="btn btn-outline-secondary" data-cmd="removeFormat"><i class="bi bi-eraser"></i></button>
        </div>
        <div class="border rounded p-2 bg-light-subtle field-content-editor" contenteditable="true" style="min-height: 120px;"></div>
        <input type="hidden" class="field-content">
        <div class="form-text">Add styled text that appears in the form without requiring an input.</div>
      </div>
    </div>
  </div>
</template>

<template id="pageRowTemplate">
  <div class="border rounded p-3 d-flex align-items-center justify-content-between page-row">
    <div class="d-flex flex-column flex-grow-1 me-3">
      <div class="d-flex gap-3">
        <div style="width: 90px;">
          <label class="form-label fw-semibold">Page #</label>
          <input type="number" class="form-control page-number" min="1" value="1">
        </div>
        <div class="flex-grow-1">
          <label class="form-label fw-semibold">Title</label>
          <input type="text" class="form-control page-title" placeholder="Page title">
        </div>
      </div>
      <div class="mt-2">
        <label class="form-label fw-semibold">Description</label>
        <textarea class="form-control page-description" rows="2" placeholder="Optional description"></textarea>
      </div>
    </div>
    <button class="btn btn-outline-danger btn-sm remove-page" type="button"><i class="bi bi-trash"></i></button>
  </div>
</template>

<template id="notificationRowTemplate">
  <div class="border rounded p-3 notification-row">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <strong>Email notification</strong>
      <button class="btn btn-sm btn-outline-danger remove-notification" type="button"><i class="bi bi-trash"></i></button>
    </div>
    <div class="mb-2">
      <label class="form-label fw-semibold">Recipient email</label>
      <input type="email" class="form-control notif-email" placeholder="someone@example.com">
      <div class="form-text">Leave blank to use role-based notifications.</div>
    </div>
    <div class="mb-2">
      <label class="form-label fw-semibold">Subject</label>
      <input type="text" class="form-control notif-subject" placeholder="New submission received">
    </div>
    <div class="mb-0">
      <label class="form-label fw-semibold">Body</label>
      <textarea class="form-control notif-body" rows="3" placeholder="Use {{field_name}} placeholders."></textarea>
    </div>
  </div>
</template>

<script>
  (function() {
    const pageTemplate = document.getElementById('pageRowTemplate').content;
    const fieldTemplate = document.getElementById('fieldRowTemplate').content;
    const notifTemplate = document.getElementById('notificationRowTemplate').content;
    const pagesContainer = document.getElementById('pagesContainer');
    const fieldsContainer = document.getElementById('fieldsContainer');
    const notifsContainer = document.getElementById('notificationsContainer');
    const lockedBadgeTitle = 'This default field is required for all forms.';
    const formNameInput = document.getElementById('form_name');
    const formSlugInput = document.getElementById('form_slug');
    let formSlugDirty = false;

    function slugify(text) {
      return (text || '')
        .toString()
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '') || '';
    }

    function setupTextEditor(row, initialHtml = '') {
      const editor = row.querySelector('.field-content-editor');
      const input = row.querySelector('.field-content');
      if (!editor || !input) return;

      if (!editor.dataset.bound) {
        editor.dataset.bound = '1';
        editor.addEventListener('input', () => {
          input.value = editor.innerHTML.trim();
          renderPreview();
        });
        row.querySelectorAll('.text-block-toolbar [data-cmd]').forEach(btn => {
          btn.addEventListener('click', (e) => {
            const cmd = btn.dataset.cmd;
            if (!cmd) return;
            e.preventDefault();
            if (cmd === 'createLink') {
              const url = prompt('Enter URL for the link:');
              if (url) document.execCommand(cmd, false, url);
            } else {
              document.execCommand(cmd, false, null);
            }
            input.value = editor.innerHTML.trim();
            renderPreview();
          });
        });
      }

      if (initialHtml) {
        editor.innerHTML = initialHtml;
        input.value = initialHtml;
      } else if (!editor.innerHTML.trim()) {
        editor.innerHTML = '<p>Enter styled text here.</p>';
        input.value = '';
      }
    }

    function toggleFieldControls(row) {
      const type = row.querySelector('.field-type').value;
      const needsOptions = ['select', 'checkbox', 'radio'].includes(type);
      const optBlock = row.querySelector('.options-container');
      if (optBlock) {
        optBlock.classList.toggle('d-none', !needsOptions);
      }
      const textBlock = row.querySelector('.text-block-container');
      const placeholderWrap = row.querySelector('.placeholder-wrap');
      const requiredWrap = row.querySelector('.required-wrap');
      const minMaxWraps = row.querySelectorAll('.field-minlen, .field-maxlen');
      const repeatableWrap = row.querySelector('.repeatable-container');

      const isTextBlock = type === 'text_block';
      const isRepeatable = type === 'repeatable_list';
      if (textBlock) {
        textBlock.classList.toggle('d-none', !isTextBlock);
      }
      if (placeholderWrap) {
        placeholderWrap.classList.toggle('d-none', isTextBlock);
      }
      if (requiredWrap) {
        requiredWrap.classList.toggle('d-none', isTextBlock);
        if (isTextBlock) {
          const req = requiredWrap.querySelector('.field-required');
          if (req) {
            req.checked = false;
          }
        }
      }
      minMaxWraps.forEach(inp => {
        const wrap = inp.closest('.col-md-4');
        if (wrap) wrap.classList.toggle('d-none', isTextBlock);
      });
      if (repeatableWrap) {
        repeatableWrap.classList.toggle('d-none', !isRepeatable);
      }

      if (isTextBlock) {
        setupTextEditor(row, row.querySelector('.field-content')?.value || '');
      }
    }

    function lockDefaultField(row, locked) {
      if (!locked) return;
      row.dataset.lockedRequired = '1';
      const req = row.querySelector('.field-required');
      const removeBtn = row.querySelector('.remove-field');
      const typeSelect = row.querySelector('.field-type');
      if (req) {
        req.checked = true;
        req.disabled = true;
        req.title = lockedBadgeTitle;
      }
      if (removeBtn) {
        removeBtn.disabled = true;
        removeBtn.title = lockedBadgeTitle;
      }
      if (typeSelect) {
        typeSelect.disabled = true;
      }
    }

    function addPage(data = {}) {
      const clone = document.importNode(pageTemplate, true);
      const el = clone.querySelector('.page-row');
      el.querySelector('.page-number').value = data.page_number || pagesContainer.children.length + 1;
      el.querySelector('.page-title').value = data.title || '';
      el.querySelector('.page-description').value = data.description || '';
      el.querySelector('.remove-page').addEventListener('click', () => el.remove());
      pagesContainer.appendChild(clone);
    }

    function addField(data = {}) {
      const clone = document.importNode(fieldTemplate, true);
      const el = clone.querySelector('.field-row');
      el.querySelector('.field-label').value = data.label || '';
      const nameInput = el.querySelector('.field-name');
      const labelInput = el.querySelector('.field-label');
      const initialLabel = data.label || '';
      const initialName = data.field_name || '';
      nameInput.value = initialName;
      const fieldType = data.type || 'text';
      el.querySelector('.field-type').value = fieldType;
      el.querySelector('.field-placeholder').value = data.placeholder || '';
      el.querySelector('.field-help').value = data.help_text || '';
      el.querySelector('.field-class').value = data.css_class || '';
      const widthSelect = el.querySelector('.field-width');
      const widthValue = data.css_class && data.css_class.match(/col-[a-z]*-?\d+/) ? data.css_class.match(/col-[a-z]*-?\d+/)[0] : 'col-12';
      widthSelect.value = widthSelect.querySelector(`option[value="${widthValue}"]`) ? widthValue : 'col-12';
      el.querySelector('.field-page').value = data.page_number || 1;
      el.querySelector('.field-required').checked = !!(data.is_required || data.required);
      const optArray = Array.isArray(data.options) ? data.options : [];
      const contentHtml = (!Array.isArray(data.options) && data.options && data.options.content_html) ? data.options.content_html : (data.content_html || '');
      const repeatableOptions = (!Array.isArray(data.options) && data.options && data.options.item_label) ? data.options : {};
      const lockedRequired = !!(data.locked_required || (data.options && !Array.isArray(data.options) && data.options.locked_required));
      el.querySelector('.field-options').value = optArray.join(', ');
      const rules = data.validation_rules || {};
      el.querySelector('.field-minlen').value = rules.min_length || '';
      el.querySelector('.field-maxlen').value = rules.max_length || '';
      if (fieldType === 'text_block') {
        setupTextEditor(el, contentHtml);
      }
      if (fieldType === 'repeatable_list') {
        el.querySelector('.repeatable-item-label').value = repeatableOptions.item_label || 'Item';
        el.querySelector('.repeatable-item-placeholder').value = repeatableOptions.item_placeholder || '';
        el.querySelector('.repeatable-add-label').value = repeatableOptions.add_button_label || 'Add item';
      }
      lockDefaultField(el, lockedRequired);

      el.querySelector('.remove-field').addEventListener('click', () => el.remove());
      el.querySelector('.move-up').addEventListener('click', () => {
        const prev = el.previousElementSibling;
        if (prev) {
            fieldsContainer.insertBefore(el, prev);
            refreshOrder();
        }
      });
      el.querySelector('.move-down').addEventListener('click', () => {
        const next = el.nextElementSibling;
        if (next) {
            fieldsContainer.insertBefore(next, el);
            refreshOrder();
        }
      });
      widthSelect.addEventListener('change', () => {
        const val = widthSelect.value;
        const cssInput = el.querySelector('.field-class');
        const existing = cssInput.value || '';
        // Remove previous col-* token
        const stripped = existing.replace(/col-[a-z]*-?\d+/g, '').trim();
        cssInput.value = (val + ' ' + stripped).trim();
        renderPreview();
      });
      el.querySelector('.field-class').addEventListener('input', renderPreview);
      labelInput.addEventListener('input', () => {
        const autoSlug = slugify(labelInput.value);
        if (el.dataset.slugDirty !== '1' || !nameInput.value.trim()) {
          nameInput.value = autoSlug;
        }
        renderPreview();
      });
      nameInput.addEventListener('input', () => {
        el.dataset.slugDirty = '1';
        renderPreview();
      });
      el.querySelector('.field-type').addEventListener('change', renderPreview);
      el.querySelector('.field-placeholder').addEventListener('input', renderPreview);
      el.querySelector('.field-type').addEventListener('change', () => {
        toggleFieldControls(el);
        renderPreview();
      });
      el.querySelector('.field-options').addEventListener('input', renderPreview);
      const contentEditor = el.querySelector('.field-content-editor');
      if (contentEditor) {
        contentEditor.addEventListener('input', renderPreview);
      }
      el.querySelectorAll('.repeatable-container input').forEach(inp => {
        inp.addEventListener('input', renderPreview);
      });
      el.querySelector('.field-help').addEventListener('input', renderPreview);
      el.querySelector('.field-required').addEventListener('change', renderPreview);
      el.querySelector('.field-page').addEventListener('input', renderPreview);
      el.querySelector('.field-minlen').addEventListener('input', renderPreview);
      el.querySelector('.field-maxlen').addEventListener('input', renderPreview);

      fieldsContainer.appendChild(clone);
      refreshOrder();
      toggleFieldControls(el);
      const autoSlugValue = slugify(initialLabel);
      if (!initialName || initialName === autoSlugValue) {
        nameInput.value = autoSlugValue;
        el.dataset.slugDirty = '0';
      } else {
        el.dataset.slugDirty = '1';
      }
    }

    function addNotification(data = {}) {
      const clone = document.importNode(notifTemplate, true);
      const el = clone.querySelector('.notification-row');
      el.querySelector('.notif-email').value = data.recipient_email || '';
      el.querySelector('.notif-subject').value = data.subject_template || data.subject || '';
      el.querySelector('.notif-body').value = data.body_template || data.body || '';
      el.querySelector('.remove-notification').addEventListener('click', () => el.remove());
      notifsContainer.appendChild(clone);
    }

    function refreshOrder() {
      [...fieldsContainer.querySelectorAll('.field-row')].forEach((row, idx) => {
        row.querySelector('.order-badge').textContent = idx + 1;
      });
    }

    function toggleOptions(row) {
      toggleFieldControls(row);
    }

    function serializePages() {
      const pages = [];
      pagesContainer.querySelectorAll('.page-row').forEach(row => {
        pages.push({
          page_number: parseInt(row.querySelector('.page-number').value || '1', 10),
          title: row.querySelector('.page-title').value,
          description: row.querySelector('.page-description').value,
        });
      });
      return pages;
    }

    function serializeFields() {
      const fields = [];
      fieldsContainer.querySelectorAll('.field-row').forEach((row, idx) => {
        const type = row.querySelector('.field-type').value;
        const lockedRequired = row.dataset.lockedRequired === '1';
        const minLength = row.querySelector('.field-minlen').value;
        const maxLength = row.querySelector('.field-maxlen').value;
        const rules = {};
        let options = [];
        let contentHtml = '';
        if (minLength !== '') rules.min_length = parseInt(minLength, 10);
        if (maxLength !== '') rules.max_length = parseInt(maxLength, 10);
        if (type === 'email') {
          rules.type = 'email';
        } else if (type === 'number') {
          rules.type = 'number';
        }

        if (type === 'text_block') {
          contentHtml = row.querySelector('.field-content')?.value || '';
          options = { content_html: contentHtml };
        } else if (type === 'repeatable_list') {
          const itemLabel = row.querySelector('.repeatable-item-label')?.value || 'Item';
          const itemPlaceholder = row.querySelector('.repeatable-item-placeholder')?.value || '';
          const addLabel = row.querySelector('.repeatable-add-label')?.value || 'Add item';
          options = {
            item_label: itemLabel,
            item_placeholder: itemPlaceholder,
            add_button_label: addLabel,
          };
        } else {
          const optionsRaw = row.querySelector('.field-options').value;
          options = optionsRaw
            ? optionsRaw.split(',').map(s => s.trim()).filter(Boolean)
            : [];
          if (lockedRequired && options.length === 0) {
            options = { locked_required: true };
          } else if (lockedRequired && !Array.isArray(options) && options) {
            options.locked_required = true;
          }
        }

        fields.push({
          field_name: row.querySelector('.field-name').value || ('field_' + (idx + 1)),
          label: row.querySelector('.field-label').value || 'Field ' + (idx + 1),
          type: type,
          placeholder: row.querySelector('.field-placeholder').value,
          help_text: row.querySelector('.field-help').value,
          css_class: row.querySelector('.field-class').value,
          is_required: type === 'text_block' ? 0 : (row.querySelector('.field-required').checked ? 1 : 0),
          options: options,
          content_html: contentHtml,
          page_number: parseInt(row.querySelector('.field-page').value || '1', 10),
          order_index: idx,
          validation_rules: rules,
          locked_required: lockedRequired ? 1 : 0,
        });
      });
      return fields;
    }

    function serializeNotifications() {
      const notifications = [];
      notifsContainer.querySelectorAll('.notification-row').forEach(row => {
        notifications.push({
          recipient_email: row.querySelector('.notif-email').value,
          subject_template: row.querySelector('.notif-subject').value,
          body_template: row.querySelector('.notif-body').value,
          is_active: 1,
        });
      });
      return notifications;
    }

    function collectDefinition() {
      const definition = {
        form: {
          name: document.getElementById('form_name').value,
          slug: document.getElementById('form_slug').value,
          description: document.getElementById('form_description').value,
          status: document.getElementById('form_status').value,
          is_public: document.getElementById('form_public').checked ? 1 : 0,
          require_login: document.getElementById('form_require_login').checked ? 1 : 0,
          captcha_enabled: document.getElementById('form_captcha').checked ? 1 : 0,
          multi_page: document.getElementById('form_multi_page').checked ? 1 : 0,
          theme: document.getElementById('form_theme').value,
          custom_css: document.getElementById('form_css').value,
        },
        pages: serializePages(),
        fields: serializeFields(),
        notifications: serializeNotifications(),
        acl: [],
      };

      document.querySelectorAll('input[name^="acl"]').forEach(input => {
        if (input.checked) {
          const roleIdMatch = input.name.match(/acl\[(\d+)\]/);
          const roleId = roleIdMatch ? roleIdMatch[1] : null;
          if (roleId) {
            definition.acl.push({ role_id: parseInt(roleId, 10), permission: input.value });
          }
        }
      });
      return definition;
    }

    document.getElementById('addPageBtn').addEventListener('click', () => { addPage(); renderPreview(); });
    document.getElementById('addFieldBtn').addEventListener('click', () => {
      addField({ type: document.getElementById('new_field_type').value });
      renderPreview();
    });
    document.getElementById('addNotificationBtn').addEventListener('click', () => addNotification());

    document.getElementById('builderForm').addEventListener('submit', (e) => {
      const definition = collectDefinition();
      document.getElementById('definition_json').value = JSON.stringify(definition);
    });

    // Seed data
    const seedPages = <?= json_encode($pages ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const seedFields = <?= json_encode($fields ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const seedNotifications = <?= json_encode($notifications ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const defaultRequiredFields = [
      {
        label: 'First Name',
        field_name: 'first_name',
        type: 'text',
        placeholder: 'Enter your first name',
        css_class: 'col-md-6',
        is_required: 1,
        locked_required: true,
      },
      {
        label: 'Last Name',
        field_name: 'last_name',
        type: 'text',
        placeholder: 'Enter your last name',
        css_class: 'col-md-6',
        is_required: 1,
        locked_required: true,
      },
      {
        label: 'Email Address',
        field_name: 'email',
        type: 'email',
        placeholder: 'name@example.com',
        css_class: 'col-12',
        is_required: 1,
        validation_rules: { type: 'email' },
        locked_required: true,
      },
    ];

    if (seedPages.length) {
      seedPages.forEach(p => addPage(p));
    } else {
      addPage({ page_number: 1, title: 'Page 1' });
    }

    if (seedFields.length) {
      seedFields.forEach(f => addField(f));
    } else {
      defaultRequiredFields.forEach(f => addField(f));
    }

    if (seedNotifications.length) {
      seedNotifications.forEach(n => addNotification(n));
    } else {
      addNotification({ subject_template: 'New submission for {{form.name}}', body_template: 'See the admin area for details.' });
    }

    // Floating panel handling
    const panelIds = { preview: 'previewCard', notifications: 'notificationsCard', styling: 'stylingCard' };
    const panelPlaceholders = {};
    let panelsFloating = false;
    let draggingCard = null;
    let dragOffset = { x: 0, y: 0 };
    const previewContainerEl = document.getElementById('previewContainer');
    const previewContainerInitialStyle = previewContainerEl ? previewContainerEl.getAttribute('style') || '' : '';

    function ensurePlaceholder(key, el) {
      if (!panelPlaceholders[key]) {
        const marker = document.createComment('panel-' + key);
        el.parentNode.insertBefore(marker, el);
        panelPlaceholders[key] = marker;
      }
      return panelPlaceholders[key];
    }

    function makeDraggable(card) {
      const handle = card.querySelector('.panel-drag-handle') || card;
      handle.style.cursor = 'move';
      handle.addEventListener('mousedown', (e) => {
        if (!panelsFloating) return;
        draggingCard = card;
        const rect = card.getBoundingClientRect();
        dragOffset = { x: e.clientX - rect.left, y: e.clientY - rect.top };
        document.addEventListener('mousemove', dragMove);
        document.addEventListener('mouseup', dragEnd);
      });
    }

    function makeResizable(card) {
      let resizing = false;
      let start = { x: 0, y: 0, w: 0, h: 0 };
      let resizer = card.querySelector('.floating-resize');
      if (!resizer) {
        resizer = document.createElement('div');
        resizer.className = 'floating-resize';
        card.appendChild(resizer);
      }
      resizer.addEventListener('mousedown', (e) => {
        e.preventDefault();
        resizing = true;
        const rect = card.getBoundingClientRect();
        start = { x: e.clientX, y: e.clientY, w: rect.width, h: rect.height };
        document.addEventListener('mousemove', onResize);
        document.addEventListener('mouseup', stopResize);
      });

      function onResize(e) {
        if (!resizing) return;
        const newW = Math.max(260, start.w + (e.clientX - start.x));
        const newH = Math.max(180, start.h + (e.clientY - start.y));
        card.style.width = newW + 'px';
        card.style.height = newH + 'px';
      }

      function stopResize() {
        resizing = false;
        document.removeEventListener('mousemove', onResize);
        document.removeEventListener('mouseup', stopResize);
      }
    }

    function dragMove(e) {
      if (!draggingCard) return;
      const left = Math.max(8, e.clientX - dragOffset.x);
      const top = Math.max(70, e.clientY - dragOffset.y);
      draggingCard.style.left = left + 'px';
      draggingCard.style.top = top + 'px';
    }

    function dragEnd() {
      draggingCard = null;
      document.removeEventListener('mousemove', dragMove);
      document.removeEventListener('mouseup', dragEnd);
    }

    function updatePanelButtons() {
      document.querySelectorAll('.panel-pin').forEach(btn => {
        btn.innerHTML = panelsFloating ? '<i class="bi bi-pin-angle"></i> Dock' : '<i class="bi bi-arrows-move"></i> Float';
      });
    }

    function adjustFloatingContent(floating) {
      if (!previewContainerEl) return;
      if (floating) {
        previewContainerEl.style.transform = 'scale(1)';
        previewContainerEl.style.width = '100%';
        previewContainerEl.style.maxWidth = '100%';
        previewContainerEl.style.transition = 'width 0.1s ease';
      } else {
        previewContainerEl.setAttribute('style', previewContainerInitialStyle);
      }
    }

    function toggleFloatingPanels(enable) {
      panelsFloating = enable;
      const paletteCol = document.getElementById('fieldPaletteCol');
      const panelsCol = document.getElementById('panelsCol');
      Object.keys(panelIds).forEach((key, idx) => {
        const el = document.getElementById(panelIds[key]);
        if (!el) return;
        const placeholder = ensurePlaceholder(key, el);
        if (enable) {
          document.body.appendChild(el);
          el.classList.add('floating-panel', 'shadow-lg', 'position-fixed');
          el.style.width = el.style.width || '380px';
          el.style.height = el.style.height || '';
          el.style.top = (110 + idx * 40) + 'px';
          el.style.left = '';
          el.style.right = '';
          positionFloatingPanels();
          makeDraggable(el);
          makeResizable(el);
        } else if (placeholder && placeholder.parentNode) {
          placeholder.parentNode.insertBefore(el, placeholder);
          el.classList.remove('floating-panel', 'position-fixed', 'shadow-lg');
          el.style.top = '';
          el.style.left = '';
          el.style.width = '';
          el.style.height = '';
        }
      });

      if (paletteCol) {
        paletteCol.classList.toggle('col-12', enable);
        paletteCol.classList.toggle('col-lg-6', !enable);
      }
      if (panelsCol) {
        panelsCol.classList.toggle('d-none', enable);
      }
      adjustFloatingContent(enable);
      updatePanelButtons();
    }

    const floatingStyle = document.createElement('style');
    floatingStyle.textContent = `
      .floating-panel{z-index:1055; cursor:move; min-width:260px;}
      .floating-panel .panel-drag-handle{cursor:move;}
      .floating-resize{position:absolute; width:14px; height:14px; right:4px; bottom:4px; cursor:nwse-resize; background:rgba(0,0,0,0.15); border-radius:3px;}
      .floating-panel .card-body{height:100%; display:flex; flex-direction:column; overflow:hidden;}
      .floating-panel #previewWrapper{flex:1 1 auto; min-height:300px; overflow:auto;}
      .floating-panel #notificationsContainer{flex:1 1 auto; min-height:0; overflow:auto; max-height:none;}
      .floating-panel #form_css{min-height:160px;}
    `;
    document.head.appendChild(floatingStyle);

    document.querySelectorAll('.panel-pin').forEach(btn => {
      btn.addEventListener('click', () => {
        toggleFloatingPanels(!panelsFloating);
      });
    });

    function positionFloatingPanels() {
      if (!panelsFloating) return;
      const preview = document.getElementById(panelIds.preview);
      const notif = document.getElementById(panelIds.notifications);
      const styling = document.getElementById(panelIds.styling);
      const margin = 16;
      const baseTop = 110;
      if (preview) {
        const w = preview.getBoundingClientRect().width || 380;
        preview.style.left = margin + 'px';
        preview.style.top = baseTop + 'px';
        preview.style.right = '';
        preview.style.maxWidth = (window.innerWidth - margin * 2) + 'px';
      }
      if (notif) {
        const w = notif.getBoundingClientRect().width || 380;
        notif.style.left = (window.innerWidth - w - margin) + 'px';
        notif.style.top = baseTop + 'px';
        notif.style.right = '';
      }
      if (styling) {
        const w = styling.getBoundingClientRect().width || 380;
        styling.style.left = (window.innerWidth - w - margin) + 'px';
        styling.style.top = (baseTop + 60) + 'px';
        styling.style.right = '';
      }
    }

    window.addEventListener('resize', positionFloatingPanels);

    if (formNameInput && formSlugInput) {
      formSlugInput.addEventListener('input', () => { formSlugDirty = true; });
      formNameInput.addEventListener('input', () => {
        if (!formSlugDirty || !formSlugInput.value.trim()) {
          formSlugInput.value = slugify(formNameInput.value);
        }
      });
    }

    renderPreview();

    function renderPreview() {
      const def = collectDefinition();
      const container = document.getElementById('previewContainer');
      container.innerHTML = '';
      const styleEl = document.getElementById('previewCustomCss');
      styleEl.textContent = def.form.custom_css || '';

      const pages = def.pages.length ? def.pages : [{ page_number: 1, title: def.form.name || 'Page 1', description: '' }];
      const fieldsByPage = {};
      def.fields.forEach(f => {
        const page = f.page_number || 1;
        if (!fieldsByPage[page]) fieldsByPage[page] = [];
        fieldsByPage[page].push(f);
      });

      // Ensure fields are in order_index order
      Object.keys(fieldsByPage).forEach(page => {
        fieldsByPage[page].sort((a, b) => (a.order_index ?? 0) - (b.order_index ?? 0));
      });

      pages.sort((a,b) => (a.page_number||0) - (b.page_number||0));
      pages.forEach(page => {
        const pageDiv = document.createElement('div');
        pageDiv.className = 'form-page mb-4';
        if (page.title) {
          const h = document.createElement('h5');
          h.textContent = page.title;
          pageDiv.appendChild(h);
        }
        if (page.description) {
          const p = document.createElement('p');
          p.className = 'text-muted small';
          p.textContent = page.description;
          pageDiv.appendChild(p);
        }

        const row = document.createElement('div');
        row.className = 'row g-3';

        (fieldsByPage[page.page_number] || []).forEach(field => {
          const fieldWrap = document.createElement('div');
          fieldWrap.className = 'mb-3 col-12 ' + (field.css_class || '');
          fieldWrap.setAttribute('draggable', 'true');
          fieldWrap.dataset.fieldName = field.field_name;
          fieldWrap.dataset.pageNumber = page.page_number;

          fieldWrap.addEventListener('dragstart', (ev) => {
            ev.dataTransfer.setData('text/plain', field.field_name);
            fieldWrap.classList.add('opacity-50');
          });
          fieldWrap.addEventListener('dragend', () => {
            fieldWrap.classList.remove('opacity-50');
          });
          fieldWrap.addEventListener('dragover', (ev) => {
            ev.preventDefault();
            fieldWrap.classList.add('border', 'border-primary');
          });
          fieldWrap.addEventListener('dragleave', () => {
            fieldWrap.classList.remove('border', 'border-primary');
          });
          fieldWrap.addEventListener('drop', (ev) => {
            ev.preventDefault();
            fieldWrap.classList.remove('border', 'border-primary');
            const draggedName = ev.dataTransfer.getData('text/plain');
            if (!draggedName || draggedName === field.field_name) return;
            reorderField(draggedName, field.field_name, page.page_number);
          });
          const type = (field.type || 'text').toLowerCase();
          const optsRaw = field.options;
          const opts = Array.isArray(optsRaw) ? optsRaw : [];
          const contentHtml = (!Array.isArray(optsRaw) && optsRaw && optsRaw.content_html) ? optsRaw.content_html : (field.content_html || '');

          if (type === 'text_block') {
            if (field.label) {
              const heading = document.createElement('div');
              heading.className = 'fw-semibold mb-1';
              heading.textContent = field.label;
              fieldWrap.appendChild(heading);
            }
            const content = document.createElement('div');
            content.className = 'content-block';
            content.innerHTML = contentHtml || '<div class="text-muted small">Text block</div>';
            fieldWrap.appendChild(content);
            row.appendChild(fieldWrap);
            return;
          }

          const label = document.createElement('label');
          label.className = 'form-label';
          label.textContent = field.label || field.field_name;
          if (field.is_required) {
            const req = document.createElement('span');
            req.className = 'text-danger';
            req.textContent = ' *';
            label.appendChild(req);
          }
          fieldWrap.appendChild(label);

          if (type === 'repeatable_list') {
            const optsObj = Array.isArray(optsRaw) ? {} : (optsRaw || {});
            const addBtn = document.createElement('button');
            addBtn.type = 'button';
            addBtn.className = 'btn btn-sm btn-outline-secondary';
            addBtn.textContent = optsObj.add_button_label || 'Add item';
            addBtn.disabled = true;

            const list = document.createElement('div');
            list.className = 'd-flex flex-column gap-2';
            const item = document.createElement('div');
            item.className = 'input-group';
            const itemInput = document.createElement('input');
            itemInput.type = 'text';
            itemInput.className = 'form-control';
            itemInput.placeholder = optsObj.item_placeholder || 'Enter item';
            itemInput.disabled = true;
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-outline-danger';
            removeBtn.textContent = 'Remove';
            removeBtn.disabled = true;
            item.appendChild(itemInput);
            item.appendChild(removeBtn);
            list.appendChild(item);

            fieldWrap.appendChild(list);
            fieldWrap.appendChild(addBtn);
            if (field.help_text) {
              const help = document.createElement('div');
              help.className = 'form-text';
              help.textContent = field.help_text;
              fieldWrap.appendChild(help);
            }
            row.appendChild(fieldWrap);
            return;
          }

          let inputEl;
          if (type === 'textarea') {
            inputEl = document.createElement('textarea');
            inputEl.className = 'form-control';
            inputEl.placeholder = field.placeholder || '';
            inputEl.rows = 3;
          } else if (type === 'select') {
            inputEl = document.createElement('select');
            inputEl.className = 'form-select';
            const blank = document.createElement('option');
            blank.value = '';
            blank.textContent = 'Please select';
            inputEl.appendChild(blank);
            opts.forEach(opt => {
              const val = typeof opt === 'object' ? opt.value : opt;
              const lbl = typeof opt === 'object' ? opt.label : opt;
              const o = document.createElement('option');
              o.value = val;
              o.textContent = lbl;
              inputEl.appendChild(o);
            });
          } else if (type === 'checkbox' || type === 'radio') {
            inputEl = document.createElement('div');
            inputEl.className = 'd-flex flex-column gap-2';
            opts.forEach((opt, idx) => {
              const val = typeof opt === 'object' ? opt.value : opt;
              const lbl = typeof opt === 'object' ? opt.label : opt;
              const checkWrap = document.createElement('div');
              checkWrap.className = 'form-check';
              const inp = document.createElement('input');
              inp.type = type;
              inp.className = 'form-check-input';
              inp.id = field.field_name + '_' + idx;
              inp.disabled = true;
              const lab = document.createElement('label');
              lab.className = 'form-check-label';
              lab.setAttribute('for', inp.id);
              lab.textContent = lbl;
              checkWrap.appendChild(inp);
              checkWrap.appendChild(lab);
              inputEl.appendChild(checkWrap);
            });
            if (opts.length === 0) {
              const muted = document.createElement('div');
              muted.className = 'text-muted small';
              muted.textContent = 'Add at least one option to preview choices.';
              inputEl.appendChild(muted);
            }
          } else {
            inputEl = document.createElement('input');
            inputEl.type = type;
            inputEl.className = 'form-control';
            inputEl.placeholder = field.placeholder || '';
          }

          if (inputEl) {
            fieldWrap.appendChild(inputEl);
          }

          if (field.help_text) {
            const help = document.createElement('div');
            help.className = 'form-text';
            help.textContent = field.help_text;
            fieldWrap.appendChild(help);
          }

          row.appendChild(fieldWrap);
        });

        pageDiv.appendChild(row);
        container.appendChild(pageDiv);
        // Add a visual separator between pages
        const sep = document.createElement('hr');
        sep.className = 'my-3 page-separator';
        container.appendChild(sep);
      });
      // Remove trailing separator
      const seps = container.querySelectorAll('.page-separator');
      if (seps.length) {
        seps[seps.length - 1].remove();
      }
    }

    // Trigger live preview on any input change (debounced light)
    let previewTimer = null;
    document.getElementById('builderForm').addEventListener('input', () => {
      clearTimeout(previewTimer);
      previewTimer = setTimeout(renderPreview, 150);
    });

    function reorderField(sourceName, targetName, targetPage) {
      const rows = Array.from(fieldsContainer.querySelectorAll('.field-row'));
      const sourceRow = rows.find(r => (r.querySelector('.field-name').value || '').trim() === sourceName);
      const targetRow = rows.find(r => (r.querySelector('.field-name').value || '').trim() === targetName);
      if (!sourceRow || !targetRow) return;

      const sourceIdx = rows.indexOf(sourceRow);
      const targetIdx = rows.indexOf(targetRow);
      if (sourceIdx < targetIdx) {
        fieldsContainer.insertBefore(sourceRow, targetRow.nextSibling);
      } else {
        fieldsContainer.insertBefore(sourceRow, targetRow);
      }

      const pageInput = sourceRow.querySelector('.field-page');
      if (pageInput) {
        pageInput.value = targetPage;
      }

      refreshOrder();
      renderPreview();
    }

    document.getElementById('aiSuggestBtn').addEventListener('click', () => {
      const desc = document.getElementById('ai_description').value.trim();
      if (!desc) {
        alert('Describe your form first.');
        return;
      }
      const btn = document.getElementById('aiSuggestBtn');
      btn.setAttribute('disabled', 'disabled');
      btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Thinking...';

      fetch('/admin/forms/ai/suggest', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': <?= json_encode($csrfToken) ?>,
        },
        body: JSON.stringify({ description: desc })
      })
      .then(r => r.json())
      .then(data => {
        if (data.suggestions) {
          data.suggestions.forEach(s => addField(s));
        }
      })
      .catch(() => alert('Could not fetch suggestions right now.'))
      .finally(() => {
        btn.removeAttribute('disabled');
        btn.innerHTML = '<i class="bi bi-magic"></i> Suggest fields';
      });
    });
  })();
</script>

