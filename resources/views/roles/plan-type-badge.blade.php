<span class="study-plan-type study-plan-type-{{ $planType }}">{{ match ($planType) {
    'personal' => 'Personalised plan',
    'changes' => 'Default and personalised plan comparison',
    default => 'Default intake plan',
} }}</span>
