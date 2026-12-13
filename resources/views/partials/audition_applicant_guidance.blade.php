<details class="audition-applicant-guide">
  <summary>
    <i data-lucide="clipboard-list" class="audition-guide-icon" aria-hidden="true"></i>
    <span>{{ !empty($approvedAudition) ? 'Benefits after acceptance' : 'Audition requirements and member benefits' }}</span>
    <i data-lucide="chevron-down" class="audition-guide-chevron" aria-hidden="true"></i>
  </summary>
  <div class="audition-guide-content">
    <dl class="audition-guide-steps">
      @empty($approvedAudition)
        <div>
          <dt>Before applying</dt>
          <dd>Choose a group and prepare your performer résumé. For dance auditions, upload your performance video or provide a downloadable Google Drive file link.</dd>
          <dd>OCA screens your application, assigned evaluators review the audition, and OCA releases the result.</dd>
        </div>
      @endempty
      <div>
        <dt>After acceptance</dt>
        <dd>Complete OCA onboarding to record your RPAG membership. Members can train and perform with their group.</dd>
      </div>
    </dl>
    <div class="audition-guide-benefits">
      <strong>Member benefits</strong>
      <dl>
        <div>
          <dt>Stipend</dt>
          <dd>Active undergraduate RPAG members can apply after two consecutive active semesters. Applicants need key performer roles in competitions and no failing grades during those semesters. Approved stipend is ₱60 per verified hour of qualifying training or performance, subject to available funds.</dd>
        </div>
        <div>
          <dt>PATHFit exemption</dt>
          <dd>Eligible members enrolled in PATHFit may submit training evidence for faculty review.</dd>
        </div>
        <div>
          <dt>BANTOG recognition</dt>
          <dd>Students may submit documented artistic achievements for evaluation.</dd>
        </div>
      </dl>
    </div>
  </div>
</details>
