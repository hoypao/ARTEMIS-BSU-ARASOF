(function () {
  'use strict';
  var changePhoto = document.getElementById('changeStudentPhoto');
  if (changePhoto) changePhoto.addEventListener('click', function () { document.getElementById('photoUploadInput').click(); });
  document.addEventListener('click', function (event) {
    var action = event.target.closest('[data-student-target]');
    if (!action) return;
    var target = document.getElementById(action.dataset.studentTarget);
    if (!target) return;
    requestAnimationFrame(function () {
      if (target.tagName === 'DETAILS') target.open = true;
      target.classList.add('student-target-highlight');
      target.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
      var input = target.querySelector('textarea, input:not([type="hidden"]), select, button, summary');
      if (input) input.focus({ preventScroll: true });
      setTimeout(function () { target.classList.remove('student-target-highlight'); }, 1800);
    });
  });

  var gradeForm = document.querySelector('[data-grade-report-preview]');
  if (!gradeForm) return;

  var file = gradeForm.elements.grade_document;
  var year = gradeForm.elements.academic_year;
  var semester = gradeForm.elements.semester;
  var gwa = gradeForm.elements.gwa;
  var notice = gradeForm.querySelector('[data-grade-file-status]');
  var preview = gradeForm.querySelector('[data-grade-import]');
  var periodSelect = preview.querySelector('[data-grade-period]');
  var rows = preview.querySelector('[data-grade-rows]');
  var manualPeriodFields = gradeForm.querySelectorAll('[data-grade-manual-period]');
  var submitButton = gradeForm.querySelector('button[type="submit"]');
  var periods = [];
  var checking = null;

  function showGradePeriod() {
    var selection = periods[Number(periodSelect.value)];
    if (!selection) return;
    year.value = selection.academicYear;
    semester.value = selection.semester;
    gwa.value = selection.gwa || '';
    gwa.readOnly = selection.gwa !== null;
    var checks = selection.checks || [];
    notice.textContent = checks.length
      ? 'Needs OCA review. ' + checks.join(' ')
      : 'BatStateU format matched. Check the autofilled details against your file before submitting.';
    rows.replaceChildren();
    selection.courses.forEach(function (course) {
      var row = document.createElement('li');
      var grade = document.createElement('strong');
      grade.textContent = course.grade;
      row.append(course.code + ' · ' + course.title + ' · ' + course.credits + ' unit(s)', grade);
      rows.append(row);
    });
  }

  periodSelect.addEventListener('change', showGradePeriod);
  gradeForm.addEventListener('submit', function (event) {
    if (checking) event.preventDefault();
  });
  file.addEventListener('change', async function () {
    if (checking) checking.abort();
    checking = null;
    file.setCustomValidity('');
    notice.hidden = true;
    notice.classList.remove('is-error');
    preview.hidden = true;
    manualPeriodFields.forEach(function (field) { field.hidden = false; });
    if (periods.length) year.value = '';
    periods = [];
    if (gwa.readOnly) gwa.value = '';
    gwa.readOnly = false;
    submitButton.disabled = false;
    if (!file.files.length) return;

    notice.textContent = 'Checking grade report…';
    notice.hidden = false;
    var controller = new AbortController();
    checking = controller;
    submitButton.disabled = true;
    var timeout = setTimeout(function () { controller.abort(); }, 35000);
    var data = new FormData();
    data.append('csrf_token', gradeForm.elements.csrf_token.value);
    data.append('grade_document', file.files[0]);

    try {
      var result = await fetch(gradeForm.dataset.gradeReportPreview, {
        method: 'POST', headers: { Accept: 'application/json' }, body: data, signal: controller.signal,
      });
      if (checking !== controller) return;
      if (!result.ok && result.status !== 422) throw new Error('Preview unavailable');
      var review = await result.json();
      if (checking !== controller) return;
      if (result.status === 422) {
        notice.textContent = review.message;
        notice.classList.add('is-error');
        file.setCustomValidity(review.message);
        return;
      }
      periods = review.periods;
      if (!periods.length) {
        notice.textContent = review.message || 'Enter the semester details for OCA review.';
        return;
      }

      periodSelect.replaceChildren();
      periods.forEach(function (period, index) {
        var label = period.semester === 'Summer' ? 'Summer' : period.semester + ' semester';
        periodSelect.add(new Option(label + ' · AY ' + period.academicYear, index));
      });
      var selected = periods.findIndex(function (period) {
        return period.academicYear === year.value && period.semester === semester.value;
      });
      periodSelect.selectedIndex = Math.max(0, selected);
      preview.hidden = false;
      manualPeriodFields.forEach(function (field) { field.hidden = true; });
      showGradePeriod();
    } catch (error) {
      if (checking === controller) notice.textContent = 'Preview unavailable. The file will be checked when you submit.';
    } finally {
      clearTimeout(timeout);
      if (checking === controller) {
        checking = null;
        submitButton.disabled = false;
      }
    }
  });
})();
