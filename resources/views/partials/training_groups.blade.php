@foreach ($groups as $key => $group)
  <option value="{{ $key }}">{{ $group->troupe_name }} · {{ $group->trainer_id ? $group->first_name.' '.$group->last_name : 'OCA managed' }} · {{ $group->member_count }} member(s)</option>
@endforeach
