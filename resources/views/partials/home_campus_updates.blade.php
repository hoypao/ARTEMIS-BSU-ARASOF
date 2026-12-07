@if($isStudent)
  @include('partials.home_student_updates')
@else
  @include('partials.home_guest_updates')
@endif
