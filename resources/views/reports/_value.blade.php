@switch($type)
    @case('money'){{ rupiah($v) }}@break
    @case('percent'){{ number_format($v, 1, ',', '.') }}%@break
    @case('int'){{ number_format($v, 0, ',', '.') }}@break
    @default{{ qty($v) }}
@endswitch
