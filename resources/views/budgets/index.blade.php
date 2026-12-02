<x-app-layout title="Budgeting" :subtitle="\Illuminate\Support\Carbon::parse($period.'-01')->format('M Y') . ' · plan vs actual'">
    <x-slot:actions>
        <button type="button" onclick="openCatModal()" class="btn">
            <x-icon name="plus" class="h-3 w-3" /> Add category
        </button>
        <x-period-picker :period="$period" route="budgets.index" />
    </x-slot:actions>

    @php
        $totalBudget = $overview['total_budget'];
        $totalSpent = $overview['total_spent'];
        $remaining = $totalBudget - $totalSpent;
        $usedPct = $totalBudget > 0 ? round(($totalSpent / $totalBudget) * 100) : 0;

        $periodStart = \Illuminate\Support\Carbon::parse($period.'-01');
        $isCurrentMonth = $periodStart->isSameMonth(now());
        $daysInMonth = $periodStart->daysInMonth;
        $elapsedDays = $isCurrentMonth ? max(1, now()->day) : $daysInMonth;
        $daysLeft = max(1, $daysInMonth - $elapsedDays + 1);
        $safePerDay = $remaining > 0 ? $remaining / $daysLeft : 0;
        $actualPerDay = $totalSpent / $elapsedDays;

        // Groups and their sub-categories flattened into one list, so the table
        // renders both levels without duplicating the row markup.
        $rows = [];
        foreach ($overview['groups'] as $group) {
            $rows[] = ['row' => $group, 'isGroup' => true];
            foreach ($group['children'] as $child) {
                $rows[] = ['row' => $child, 'isGroup' => false];
            }
        }

        $plannedGroups = count($overview['rows']);
        $allGroups = count($overview['groups']);
    @endphp

    <div class="panel">
        <div class="grid grid-cols-3 divide-x divide-line">
            <div class="p-3">
                <p class="lbl">Planned</p>
                <p class="num mt-1 text-[14px] font-medium leading-tight sm:text-[17px]">@money($totalBudget)</p>
                <p class="mt-0.5 text-[10px] text-faint">{{ $plannedGroups }} of {{ $allGroups }} groups planned</p>
            </div>
            <div class="p-3">
                <p class="lbl">Spent</p>
                <p class="num mt-1 text-[14px] font-medium leading-tight sm:text-[17px] text-neg">@money($totalSpent)</p>
                <p class="mt-0.5 text-[10px] text-faint">in planned groups</p>
            </div>
            <div class="p-3">
                <p class="lbl">{{ $remaining >= 0 ? 'Remaining' : 'Over budget' }}</p>
                <p class="num mt-1 text-[14px] font-medium leading-tight sm:text-[17px] {{ $remaining >= 0 ? 'text-pos' : 'text-neg' }}">@money(abs($remaining))</p>
                <p class="mt-0.5 text-[10px] text-faint">{{ $usedPct }}% of plan used</p>
            </div>
        </div>

        {{-- Runway folded into the strip so it doesn't need a panel of its own --}}
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-line bg-canvas px-3 py-[6px] text-[10px] text-muted">
            <span><span class="num">{{ $daysLeft }}</span> days left</span>
            <span>Safe to spend <span class="num text-accent">@money($safePerDay)</span>/day</span>
            <span>Actual <span class="num {{ $safePerDay > 0 && $actualPerDay > $safePerDay ? 'text-neg' : 'text-ink' }}">@money($actualPerDay)</span>/day</span>
            <span class="text-faint">
                @if ($safePerDay <= 0)
                    Budget used up — every rupiah from here is overspend.
                @elseif ($actualPerDay > $safePerDay)
                    Ahead of plan: trim about @money($actualPerDay - $safePerDay) per day.
                @else
                    On track.
                @endif
            </span>
        </div>
    </div>

    <div class="mt-3 panel">
        <div class="panel-head">
            <h2 class="text-[12px] font-medium">Budget plan</h2>
            <div class="flex items-center gap-2">
                <div class="bar w-24"><span style="width: {{ min(100, $usedPct) }}%; {{ $usedPct > 100 ? 'background:#a32d2d' : '' }}"></span></div>
                <span class="num text-[10px] {{ $usedPct > 100 ? 'text-neg' : 'text-muted' }}">{{ $usedPct }}%</span>
            </div>
        </div>

        {{-- Mobile: one card per category, because six controls per row cannot fit 390px. --}}
        <div class="divide-y divide-[#edf0f3] sm:hidden">
            @forelse ($rows as $item)
                @php
                    $row = $item['row'];
                    $category = $row['category'];
                    $isGroup = $item['isGroup'];
                    $limit = $row['amount'];
                @endphp

                <div class="px-3 py-2 {{ $isGroup ? 'bg-canvas/60' : 'pl-6' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                @if ($isGroup)
                                    <span class="h-2 w-2 shrink-0" style="background: {{ $category->color ?: '#185fa5' }}"></span>
                                @endif
                                <span class="truncate {{ $isGroup ? 'font-medium' : 'text-muted' }}">{{ $category->name }}</span>
                                @if ($isGroup)
                                    <span class="chip shrink-0">{{ count($row['children']) }}</span>
                                @endif
                                @if ($row['derived'])
                                    <span class="shrink-0 text-[10px] text-faint">auto</span>
                                @endif
                                @if ($isGroup && $row['over_allocated'])
                                    <span class="chip shrink-0 border-[#854f0b]/40 text-[#854f0b]">over</span>
                                @endif
                            </div>
                            <p class="num mt-0.5 text-[10px] text-faint">
                                Spent @money($row['spent'])
                                @if ($limit !== null && $limit > 0)
                                    · <span class="{{ $row['over'] ? 'text-neg' : '' }}">{{ $row['percent'] }}%</span>
                                @elseif ($limit === null)
                                    · not budgeted
                                @endif
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-0.5">
                            @if ($isGroup)
                                <button type="button" onclick="openCatModal(this)" data-parent="{{ $category->id }}"
                                        class="p-1 text-faint transition hover:text-accent" title="Add sub-category">
                                    <x-icon name="plus" class="h-4 w-4" />
                                </button>
                            @endif
                            <button type="button" onclick="openCatModal(this)"
                                    data-id="{{ $category->id }}"
                                    data-action="{{ route('expense.categories.update', $category) }}"
                                    data-name="{{ $category->name }}"
                                    data-parent="{{ $category->parent_id }}"
                                    data-group="{{ $isGroup ? '1' : '0' }}"
                                    data-color="{{ $category->color }}"
                                    class="p-1 text-faint transition hover:text-accent" title="Edit">
                                <x-icon name="edit" class="h-4 w-4" />
                            </button>
                            <form method="POST" action="{{ route('expense.categories.destroy', $category) }}"
                                  onsubmit="event.preventDefault(); askConfirm(this, '{{ $isGroup ? 'Delete this group and all its sub-categories? Transactions are kept as uncategorised.' : 'Delete this sub-category? Transactions are kept as uncategorised.' }}', { danger: true, label: 'Delete' })">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="_redirect" value="budgets.index">
                                <input type="hidden" name="_redirect_period" value="{{ $period }}">
                                <button class="p-1 text-faint transition hover:text-neg" title="Delete">
                                    <x-icon name="trash" class="h-4 w-4" />
                                </button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('budgets.store') }}" class="mt-1.5 flex items-center gap-1">
                        @csrf
                        <input type="hidden" name="category_id" value="{{ $category->id }}">
                        <input type="hidden" name="period" value="{{ $period }}">
                        <span class="lbl shrink-0">Limit</span>
                        <input name="amount" inputmode="numeric" placeholder="—"
                               value="{{ $limit !== null ? number_format((float) $limit, 0, ',', '.') : '' }}"
                               class="field num min-w-0 flex-1 py-[3px] text-right text-[11px]">
                        <button class="btn shrink-0 px-2 py-[3px]">Save</button>
                    </form>
                </div>
            @empty
                <div class="px-4 py-10 text-center">
                    <p class="text-[12px] font-medium">No expense categories yet</p>
                    <p class="mt-0.5 text-[11px] text-faint">Create a group first, then add sub-categories and give each one a limit.</p>
                    <button type="button" onclick="openCatModal()" class="btn btn-primary mt-2">
                        <x-icon name="plus" class="h-3 w-3" /> Add category
                    </button>
                </div>
            @endforelse
        </div>

        <div class="hidden overflow-x-auto sm:block">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="th">Category</th>
                        <th class="th w-28 text-right">Spent</th>
                        <th class="th w-44 text-right">Limit</th>
                        <th class="th w-40">Usage</th>
                        <th class="th w-20"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $item)
                        @php
                            $row = $item['row'];
                            $category = $row['category'];
                            $isGroup = $item['isGroup'];
                            $limit = $row['amount'];
                        @endphp

                        <tr class="row-hover {{ $isGroup ? 'bg-canvas/60' : '' }}">
                            <td class="td">
                                @if ($isGroup)
                                    <div class="flex items-center gap-1.5">
                                        <span class="h-2 w-2 shrink-0" style="background: {{ $category->color ?: '#185fa5' }}"></span>
                                        <span class="font-medium">{{ $category->name }}</span>
                                        <span class="chip ml-0.5">{{ $row['children'] ? count($row['children']) : 0 }}</span>
                                        @if ($row['derived'])
                                            <span class="text-[10px] text-faint" title="No limit of its own — this is the sum of the sub-category limits.">auto</span>
                                        @endif
                                        @if ($row['over_allocated'])
                                            <span class="chip border-[#854f0b]/40 text-[#854f0b]" title="Sub-category limits add up to more than the group limit.">over-allocated</span>
                                        @endif
                                    </div>
                                @else
                                    <div class="flex items-center gap-1.5 pl-4">
                                        <span class="text-faint">·</span>
                                        <span class="text-muted">{{ $category->name }}</span>
                                    </div>
                                @endif
                            </td>

                            <td class="td num text-right {{ $row['over'] ? 'text-neg' : ($isGroup ? 'font-medium' : 'text-muted') }}">
                                @money($row['spent'])
                            </td>

                            <td class="td">
                                <div class="flex items-center justify-end gap-0.5">
                                    <form method="POST" action="{{ route('budgets.store') }}" class="flex items-center gap-1">
                                        @csrf
                                        <input type="hidden" name="category_id" value="{{ $category->id }}">
                                        <input type="hidden" name="period" value="{{ $period }}">
                                        <input name="amount" inputmode="numeric" placeholder="—"
                                               value="{{ $limit !== null ? number_format((float) $limit, 0, ',', '.') : '' }}"
                                               title="Empty and save to remove the limit"
                                               class="field num w-24 py-[2px] text-right text-[11px]">
                                        <button class="p-1 text-faint transition hover:text-accent" title="Save limit">
                                            <x-icon name="check" class="h-3.5 w-3.5" />
                                        </button>
                                    </form>

                                    @if ($row['budget'])
                                        <form method="POST" action="{{ route('budgets.destroy', $row['budget']) }}"
                                              onsubmit="event.preventDefault(); askConfirm(this, 'Remove the limit for {{ $category->name }}?', { danger: true, label: 'Remove' })">
                                            @csrf
                                            @method('DELETE')
                                            <button class="p-1 text-faint transition hover:text-neg" title="Remove limit">
                                                <x-icon name="trash" class="h-3.5 w-3.5" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>

                            <td class="td">
                                @if ($limit !== null && $limit > 0)
                                    <div class="flex items-center gap-1.5">
                                        <div class="bar flex-1"><span style="width: {{ min(100, $row['percent']) }}%; {{ $row['over'] ? 'background:#a32d2d' : ($row['percent'] > 80 ? 'background:#854f0b' : '') }}"></span></div>
                                        <span class="num w-9 shrink-0 text-right text-[10px] text-muted">{{ $row['percent'] }}%</span>
                                    </div>
                                @elseif ($limit !== null)
                                    <span class="num text-[10px] {{ $row['spent'] > 0 ? 'text-neg' : 'text-faint' }}">
                                        {{ $row['spent'] > 0 ? 'no allowance' : 'zero limit' }}
                                    </span>
                                @else
                                    <span class="text-[10px] text-faint">not budgeted</span>
                                @endif
                            </td>

                            <td class="td">
                                <div class="flex items-center justify-end gap-0.5">
                                    @if ($isGroup)
                                        <button type="button" onclick="openCatModal(this)" data-parent="{{ $category->id }}"
                                                class="p-1 text-faint transition hover:text-accent" title="Add sub-category">
                                            <x-icon name="plus" class="h-3.5 w-3.5" />
                                        </button>
                                    @endif

                                    <button type="button" onclick="openCatModal(this)"
                                            data-id="{{ $category->id }}"
                                            data-action="{{ route('expense.categories.update', $category) }}"
                                            data-name="{{ $category->name }}"
                                            data-parent="{{ $category->parent_id }}"
                                            data-group="{{ $isGroup ? '1' : '0' }}"
                                            data-color="{{ $category->color }}"
                                            class="p-1 text-faint transition hover:text-accent" title="Edit">
                                        <x-icon name="edit" class="h-3.5 w-3.5" />
                                    </button>

                                    <form method="POST" action="{{ route('expense.categories.destroy', $category) }}"
                                          onsubmit="event.preventDefault(); askConfirm(this, '{{ $isGroup ? 'Delete this group and all its sub-categories? Transactions are kept as uncategorised.' : 'Delete this sub-category? Transactions are kept as uncategorised.' }}', { danger: true, label: 'Delete' })">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="_redirect" value="budgets.index">
                                        <input type="hidden" name="_redirect_period" value="{{ $period }}">
                                        <button class="p-1 text-faint transition hover:text-neg" title="Delete">
                                            <x-icon name="trash" class="h-3.5 w-3.5" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <p class="text-[12px] font-medium">No expense categories yet</p>
                                <p class="mt-0.5 text-[11px] text-faint">Create a group first, then add sub-categories and give each one a limit.</p>
                                <button type="button" onclick="openCatModal()" class="btn btn-primary mt-2">
                                    <x-icon name="plus" class="h-3 w-3" /> Add category
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="mt-2 px-1 text-[10px] leading-relaxed text-faint">
        A limit on a group caps the whole group; limits on its sub-categories plan it line by line.
        When only sub-category limits exist, the group limit is their sum (marked <span class="text-muted">auto</span>).
        Clear a limit field and save to remove it — a zero limit means nothing may be spent.
    </p>

    @if ($topCategories->isNotEmpty())
        @php $topMax = $topCategories->max('total') ?: 1; @endphp

        <div class="panel mt-3">
            <div class="panel-head">
                <h2 class="text-[12px] font-medium">Top spending categories</h2>
                <span class="num text-[10px] text-faint">{{ $topCategories->count() }} categories</span>
            </div>

            <table class="w-full">
                <thead>
                    <tr>
                        <th class="th w-64">Category</th>
                        <th class="th">Share</th>
                        <th class="th w-28 text-right">Spent</th>
                        <th class="th w-20 text-right">Of total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topCategories as $row)
                        <tr class="row-hover">
                            <td class="td">
                                <p class="font-medium">{{ $row['name'] }}</p>
                                <p class="text-[10px] text-faint">{{ $row['group'] }}</p>
                            </td>
                            <td class="td">
                                <div class="bar"><span style="width: {{ max(2, round(($row['total'] / $topMax) * 100)) }}%; background: {{ $row['color'] ?? '#185fa5' }}"></span></div>
                            </td>
                            <td class="td num text-right">@money($row['total'])</td>
                            <td class="td num text-right text-[10px] text-faint">
                                {{ $overview['total_spent'] > 0 ? number_format(($row['total'] / $overview['total_spent']) * 100, 1) : 0 }}%
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <x-modal id="cat-modal" title="Add category">
        <form id="cat-form" method="POST" action="{{ route('expense.categories.store') }}">
            @csrf
            <input type="hidden" name="_method" value="POST" id="cat-method">
            <input type="hidden" name="_redirect" value="budgets.index">
            <input type="hidden" name="_redirect_period" value="{{ $period }}">

            <div class="space-y-3">
                <div>
                    <label for="cat-name" class="lbl mb-1 block">Name</label>
                    <input id="cat-name" name="name" required maxlength="60" class="field" placeholder="e.g. Health">
                </div>

                <div id="cat-parent-wrap">
                    <label for="cat-parent" class="lbl mb-1 block">Parent group</label>
                    <select id="cat-parent" name="parent_id" class="field">
                        <option value="">— New top-level group —</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->id }}">{{ $group->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[10px] text-faint">Leave empty to create a group; pick a group to create a sub-category.</p>
                </div>

                <div id="cat-color-wrap">
                    <label for="cat-color" class="lbl mb-1 block">Colour</label>
                    <input id="cat-color" type="color" name="color" value="#185fa5"
                           class="h-7 w-14 cursor-pointer border border-line-strong bg-white p-0">
                    <p class="mt-1 text-[10px] text-faint">Used for the dot in reports.</p>
                </div>
            </div>

            <div class="mt-4 flex items-center gap-1.5 border-t border-line pt-3">
                <button class="btn btn-primary">Save category</button>
                <button type="button" onclick="closeModal('cat-modal')" class="btn">Cancel</button>
            </div>
        </form>
    </x-modal>

    @push('scripts')
        <script>
            (function () {
                const form = document.getElementById('cat-form');
                const method = document.getElementById('cat-method');
                const title = document.querySelector('#cat-modal [data-modal-title]');
                const nameInput = document.getElementById('cat-name');
                const parentSelect = document.getElementById('cat-parent');
                const parentWrap = document.getElementById('cat-parent-wrap');
                const colorInput = document.getElementById('cat-color');
                const colorWrap = document.getElementById('cat-color-wrap');
                const submit = form.querySelector('.btn-primary');
                const storeAction = @json(route('expense.categories.store'));

                // Colour only matters for a top-level group.
                function syncColor() {
                    colorWrap.classList.toggle('hidden', parentSelect.value !== '');
                }

                parentSelect.addEventListener('change', syncColor);

                window.openCatModal = function (button) {
                    form.reset();
                    const editing = button && button.dataset.id;

                    if (editing) {
                        const isGroup = button.dataset.group === '1';
                        form.action = button.dataset.action;
                        method.value = 'PUT';
                        nameInput.value = button.dataset.name;
                        colorInput.value = button.dataset.color || '#185fa5';

                        parentWrap.classList.toggle('hidden', isGroup);
                        parentSelect.value = isGroup ? '' : (button.dataset.parent || '');

                        colorWrap.classList.toggle('hidden', !isGroup);
                        title.textContent = isGroup ? 'Edit group' : 'Edit sub-category';
                        submit.textContent = 'Update category';
                    } else {
                        const parent = (button && button.dataset.parent) || '';
                        form.action = storeAction;
                        method.value = 'POST';
                        parentSelect.value = parent;
                        colorInput.value = '#185fa5';
                        parentWrap.classList.remove('hidden');
                        syncColor();
                        title.textContent = parent ? 'Add sub-category' : 'Add category';
                        submit.textContent = 'Save category';
                    }

                    openModal('cat-modal');
                };

                form.addEventListener('submit', function (event) {
                    if (method.value !== 'PUT') return;

                    event.preventDefault();
                    askConfirm(form, 'Save the changes to this category?', { label: 'Save changes' });
                });
            })();
        </script>
    @endpush
</x-app-layout>
