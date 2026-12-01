@php($stateInfo = config('environmental.states.' . $state))
<span class="status-pill {{ $stateInfo['tone'] }}">{{ $stateInfo['label'] }}</span>
