<form class="student-post-order" method="get" action="{{ route('student.dashboard') }}">
  <input type="hidden" name="tab" value="{{ $tab }}">
  <input type="hidden" name="focus" value="{{ $anchor }}">
  @foreach (['call_order', 'announcement_order'] as $otherField)
    @if ($field !== $otherField && request()->query($otherField) === 'oldest')
      <input type="hidden" name="{{ $otherField }}" value="oldest">
    @endif
  @endforeach
  <label for="{{ $field }}">Sort {{ $scope }}</label>
  <select id="{{ $field }}" name="{{ $field }}">
    <option value="newest" @selected($order === 'newest')>Newest first</option>
    <option value="oldest" @selected($order === 'oldest')>Oldest first</option>
  </select>
  <button type="submit" class="student-text-action">Sort</button>
</form>
