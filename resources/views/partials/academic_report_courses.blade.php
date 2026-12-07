@if ($courses)
  <details class="academic-imported-grades">
    <summary>{{ count($courses) }} imported subjects</summary>
    <ul>
      @foreach ($courses as $course)
        <li>{{ $course['code'] }} · {{ $course['title'] }} <strong>{{ $course['grade'] }}</strong></li>
      @endforeach
    </ul>
  </details>
@endif
