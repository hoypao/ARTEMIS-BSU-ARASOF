@php
    $loanToday = now()->toDateString();
@endphp
<div id="equipmentLoanRecords" class="equipment-content-panel hidden" data-equipment-view="loans">
  <div class="equipment-panel-heading">
    <div><span>Inventory</span><h3 tabindex="-1">Borrowing history</h3><p>See who borrowed each item, when it is due, and when it was returned.</p></div>
    <div class="equipment-panel-actions">
      <button type="button" class="equipment-secondary-btn" data-equipment-tab="inventory"><i data-lucide="arrow-left"></i>Back to inventory</button>
      <button type="button" class="equipment-primary-btn" data-open-equipment-editor="equipmentLoanEditor" aria-haspopup="dialog"><i data-lucide="package-minus" aria-hidden="true"></i>Record checkout</button>
    </div>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead><tr class="bg-gray-50 text-left text-xs text-gray-600">
        <th scope="col" class="px-4 py-3">Item</th>
        <th scope="col" class="px-4 py-3">Borrower</th>
        <th scope="col" class="px-4 py-3">Borrowed / Due</th>
        <th scope="col" class="px-4 py-3">Return</th>
        <th scope="col" class="px-4 py-3">Action</th>
      </tr></thead>
      <tbody>
        @forelse ($equipmentLoans as $loan)
          <tr class="border-t border-gray-100">
            <td class="px-4 py-3">
              <strong class="equipment-table-primary">{{ $loan['item_name'] }}</strong>
              <small class="equipment-table-secondary">{{ $loan['property_number'] }}</small>
              @if (str_starts_with($loan['property_number'] ?? '', ARTEMIS_DEFENSE_EQUIPMENT_PREFIX))
                <small class="equipment-table-secondary is-warning">Defense sample</small>
              @endif
            </td>
            <td class="px-4 py-3">
              <strong>{{ $loan['borrower_name'] }}</strong>
              @if ($loan['borrower_group'])<small class="block text-gray-600">{{ $loan['borrower_group'] }}</small>@endif
              <small class="block text-gray-600">{{ $loan['purpose'] }}</small>
            </td>
            <td class="px-4 py-3">
              {{ format_date($loan['borrowed_at'], 'M j, Y g:i A') }}
              <small class="block text-gray-600">Due {{ format_date($loan['due_date'], 'M j, Y') }}</small>
              @if ($loan['released_by_name'])<small class="block text-gray-600">Released by {{ $loan['released_by_name'] }}</small>@endif
            </td>
            <td class="px-4 py-3">
              @if ($loan['returned_at'])
                <strong class="text-green-700">Returned</strong>
                <small class="block text-gray-600">{{ format_date($loan['returned_at'], 'M j, Y g:i A') }} &middot; {{ $loan['return_condition'] }}</small>
                @if ($loan['received_by_name'])<small class="block text-gray-600">Received by {{ $loan['received_by_name'] }}</small>@endif
                @if ($loan['return_notes'])<small class="block text-gray-600">{{ $loan['return_notes'] }}</small>@endif
              @elseif ($loan['due_date'] < $loanToday)
                <strong class="text-red-700">Overdue</strong>
              @else
                <strong>Borrowed</strong>
              @endif
            </td>
            <td class="px-4 py-3">
              @unless ($loan['returned_at'])
                <div class="equipment-row-actions">
                  <button type="button" aria-haspopup="dialog"
                          data-equipment-return="{{ route('admin.equipment-loans.receive', $loan['loan_id']) }}"
                          data-return-equipment-id="{{ $loan['equipment_id'] }}"
                          data-return-item="{{ $loan['item_name'] }}"
                          data-return-borrower="{{ $loan['borrower_name'] }}">Record return</button>
                </div>
              @endunless
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="px-4 py-6 text-center text-gray-600">No borrowing records yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<dialog id="equipmentLoanEditor" class="equipment-loan-dialog" aria-labelledby="equipmentLoanTitle">
  <header class="equipment-loan-header">
    <span class="equipment-loan-icon"><i data-lucide="package-minus" aria-hidden="true"></i></span>
    <h3 id="equipmentLoanTitle">Record checkout</h3>
    <button type="button" class="equipment-editor-close" data-close-equipment-loan aria-label="Close checkout form"><i data-lucide="x" aria-hidden="true"></i></button>
  </header>
  <form method="post" action="{{ route('admin.equipment-loans.store') }}" data-equipment-loan-form>
    @csrf
    <div class="equipment-loan-body">
      <div class="equipment-loan-field equipment-loan-item">
        <label for="loanEquipmentInput">Item to borrow</label>
        <select name="equipment_id" id="loanEquipmentInput" required autofocus>
          <option value="">Select an available item</option>
        </select>
        <p class="equipment-loan-message" data-checkout-unavailable role="status" hidden>No items are available for checkout.</p>
      </div>
      <div class="equipment-loan-fields">
        <div class="equipment-loan-field">
          <label for="loanBorrowerName">Borrower’s full name</label>
          <input id="loanBorrowerName" name="borrower_name" autocomplete="off" maxlength="150" required>
        </div>
        <div class="equipment-loan-field">
          <label for="loanBorrowerGroup">Group or office <span>(optional)</span></label>
          <input id="loanBorrowerGroup" name="borrower_group" maxlength="150">
        </div>
        <div class="equipment-loan-field">
          <label for="loanPurpose">Purpose</label>
          <input id="loanPurpose" name="purpose" maxlength="255" placeholder="e.g. Dance rehearsal" required>
        </div>
        <div class="equipment-loan-field">
          <label for="loanDueDate">Due date</label>
          <input id="loanDueDate" name="due_date" type="date" min="{{ $loanToday }}" required>
        </div>
      </div>
      <p class="equipment-loan-message is-error" data-loan-error role="alert" hidden></p>
    </div>
    <footer class="equipment-loan-footer">
      <button type="button" class="equipment-secondary-btn" data-close-equipment-loan>Cancel</button>
      <button type="submit" class="equipment-primary-btn"><i data-lucide="check" aria-hidden="true"></i>Save checkout</button>
    </footer>
  </form>
</dialog>

<dialog id="equipmentReturnEditor" class="equipment-loan-dialog" aria-labelledby="equipmentReturnTitle">
  <header class="equipment-loan-header">
    <span class="equipment-loan-icon"><i data-lucide="package-check" aria-hidden="true"></i></span>
    <h3 id="equipmentReturnTitle" tabindex="-1" autofocus>Record return</h3>
    <button type="button" class="equipment-editor-close" data-close-equipment-loan aria-label="Close return form"><i data-lucide="x" aria-hidden="true"></i></button>
  </header>
  <form id="equipmentReturnForm" method="post" data-equipment-loan-form>
    @csrf
    <div class="equipment-loan-body">
      <div class="equipment-loan-item equipment-return-item">
        <p class="equipment-return-detail">Item being returned</p>
        <p id="equipmentReturnItem" class="equipment-return-name"></p>
        <p class="equipment-return-detail">Borrowed by <span id="equipmentReturnBorrower"></span></p>
      </div>
      <fieldset class="equipment-return-conditions">
        <legend>What condition is the item in?</legend>
        @foreach ([
            'Good' => 'Ready to borrow again.',
            'Needs Repair' => 'Keep out of circulation until repaired.',
            'Damaged' => 'Record damage and keep out of circulation.',
        ] as $condition => $description)
          <label class="equipment-return-choice">
            <input type="radio" name="return_condition" value="{{ $condition }}" required
                   aria-labelledby="returnConditionLabel{{ $loop->index }}" aria-describedby="returnConditionNote{{ $loop->index }}">
            <span class="equipment-return-choice-name" id="returnConditionLabel{{ $loop->index }}">{{ $condition }}</span>
            <span class="equipment-return-detail" id="returnConditionNote{{ $loop->index }}">{{ $description }}</span>
          </label>
        @endforeach
      </fieldset>
      <div class="equipment-loan-field">
        <label for="equipmentReturnNotes">Return notes <span>(optional)</span></label>
        <textarea id="equipmentReturnNotes" name="return_notes" rows="2" maxlength="500" placeholder="e.g. All accessories returned"></textarea>
      </div>
      <p class="equipment-loan-message is-error" data-loan-error role="alert" hidden></p>
    </div>
    <footer class="equipment-loan-footer">
      <button type="button" class="equipment-secondary-btn" data-close-equipment-loan>Cancel</button>
      <button type="submit" class="equipment-primary-btn"><i data-lucide="check" aria-hidden="true"></i>Confirm return</button>
    </footer>
  </form>
</dialog>
