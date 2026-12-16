<form method="get" action="{{ route('admin.dashboard') }}" class="ar-actions stipend-demo-expenses">
  <input type="hidden" name="section" value="{{ $previewSection }}">
  <input type="hidden" name="budget_year" value="{{ $year }}">
  <input type="hidden" name="stipend_demo" value="1">
  <label>
    Demo expenses (₱)
    <input type="number" name="demo_expenses" value="{{ $demo['sample'] ?? number_format($demo['expenses'] / 100, 2, '.', '') }}"
      class="adm-input modern-input" inputmode="decimal" min="0" max="999999999999.99" step="0.01" required>
  </label>
  <button type="submit" class="qeo-stipend-link">Calculate</button>
  @if ($demo['invalidSample'])
    <p role="alert">Enter a non-negative peso amount with up to 12 digits and 2 decimal places.</p>
  @endif
</form>
