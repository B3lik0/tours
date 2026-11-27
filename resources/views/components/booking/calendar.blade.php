@props(['dates' => [], 'date' => '', 'today' => ''])

@php
    $locale = app()->getLocale();
    $weekStart = $locale === 'en' ? 0 : 1;
    $labels = [];
    $months = [];

    foreach ($dates as $day) {
        $carbon = \Carbon\Carbon::createFromFormat('Y-m-d', $day)->locale($locale);
        $labels[$day] = $carbon->isoFormat('dddd, LL');
        $months[substr($day, 0, 7)] ??= $carbon->copy()->startOfMonth()->isoFormat('MMMM YYYY');
    }

    ksort($months);

    $weekdays = [];
    $firstWeekday = \Carbon\Carbon::parse($weekStart === 1 ? '2026-01-05' : '2026-01-04')->locale($locale);

    for ($i = 0; $i < 7; $i++) {
        $weekdays[] = $firstWeekday->copy()->addDays($i)->isoFormat('dd');
    }

    $initialMonth = $date !== '' ? substr($date, 0, 7) : (string) array_key_first($months);
@endphp

<fieldset>
    <legend class="text-sm font-medium text-slate-700">{{ __('tour.booking.date') }}</legend>

    <div
        class="mt-2 rounded-lg border border-slate-200 p-2"
        wire:key="booking-calendar-{{ $date }}"
        x-data="{
            dates: @js(array_values($dates)),
            labels: @js($labels),
            months: @js($months),
            selected: @js($date),
            today: @js($today),
            weekdays: @js($weekdays),
            weekStart: @js($weekStart),
            month: @js($initialMonth),
            get monthKeys() {
                return Object.keys(this.months);
            },
            get monthLabel() {
                return this.months[this.month] ?? '';
            },
            get canGoPrevious() {
                return this.monthKeys.indexOf(this.month) > 0;
            },
            get canGoNext() {
                return this.monthKeys.indexOf(this.month) < this.monthKeys.length - 1;
            },
            get tabStopDate() {
                if (this.selected && this.selected.slice(0, 7) === this.month) {
                    return this.selected;
                }

                return this.dates.find((day) => day.slice(0, 7) === this.month) ?? null;
            },
            get weeks() {
                const [year, month] = this.month.split('-').map(Number);
                const firstWeekday = new Date(Date.UTC(year, month - 1, 1)).getUTCDay();
                const lead = (firstWeekday - this.weekStart + 7) % 7;
                const totalDays = new Date(Date.UTC(year, month, 0)).getUTCDate();
                const cells = [];

                for (let i = 0; i < lead; i++) {
                    cells.push({ key: `lead-${i}`, date: null, day: null });
                }

                for (let day = 1; day <= totalDays; day++) {
                    const date = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;

                    cells.push({
                        key: date,
                        date,
                        day,
                        available: this.dates.includes(date),
                        selected: date === this.selected,
                        today: date === this.today,
                        label: this.labels[date] ?? '',
                    });
                }

                while (cells.length % 7 !== 0) {
                    cells.push({ key: `tail-${cells.length}`, date: null, day: null });
                }

                const weeks = [];

                for (let i = 0; i < cells.length; i += 7) {
                    weeks.push(cells.slice(i, i + 7));
                }

                return weeks;
            },
            dayClasses(cell) {
                if (cell.selected) {
                    return 'bg-teal-700 text-white';
                }

                if (cell.today) {
                    return 'border border-teal-700 text-teal-800 hover:bg-teal-50';
                }

                return 'text-slate-700 hover:bg-slate-100';
            },
            focusDate(date) {
                const button = this.$refs.grid.querySelector(`[data-date='${date}']`);

                if (button) {
                    button.focus();
                }
            },
            goToDate(date) {
                if (!date) {
                    return;
                }

                this.month = date.slice(0, 7);
                this.$nextTick(() => this.focusDate(date));
            },
            focusedDate() {
                const active = document.activeElement;

                return active && active.dataset && active.dataset.date ? active.dataset.date : this.selected;
            },
            moveFocus(direction) {
                const index = this.dates.indexOf(this.focusedDate());
                const target = this.dates[Math.max(0, Math.min(this.dates.length - 1, (index < 0 ? 0 : index) + direction))];

                this.goToDate(target);
            },
            moveByDays(days) {
                const current = this.focusedDate();

                if (!current) {
                    return;
                }

                const [year, month, day] = current.split('-').map(Number);
                const target = new Date(Date.UTC(year, month - 1, day + days));
                const key = `${target.getUTCFullYear()}-${String(target.getUTCMonth() + 1).padStart(2, '0')}-${String(target.getUTCDate()).padStart(2, '0')}`;

                if (days > 0) {
                    this.goToDate(this.dates.find((date) => date >= key));
                } else {
                    const earlier = this.dates.filter((date) => date <= key);
                    this.goToDate(earlier[earlier.length - 1]);
                }
            },
            moveMonth(direction) {
                const next = this.monthKeys[this.monthKeys.indexOf(this.month) + direction];

                if (!next) {
                    return;
                }

                this.month = next;
                this.$nextTick(() => this.focusDate(this.dates.find((date) => date.slice(0, 7) === next)));
            },
            focusEdge(edge) {
                const inMonth = this.dates.filter((date) => date.slice(0, 7) === this.month);
                const target = edge === 'last' ? inMonth[inMonth.length - 1] : inMonth[0];

                if (target) {
                    this.focusDate(target);
                }
            },
            handleKey(event) {
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    this.moveFocus(-1);
                } else if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    this.moveFocus(1);
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    this.moveByDays(-7);
                } else if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    this.moveByDays(7);
                } else if (event.key === 'PageUp') {
                    event.preventDefault();
                    this.moveMonth(-1);
                } else if (event.key === 'PageDown') {
                    event.preventDefault();
                    this.moveMonth(1);
                } else if (event.key === 'Home') {
                    event.preventDefault();
                    this.focusEdge('first');
                } else if (event.key === 'End') {
                    event.preventDefault();
                    this.focusEdge('last');
                }
            },
            select(date) {
                window.__bookingCalendarFocus = date;
                this.$wire.selectDate(date);
            },
            restoreFocus() {
                const date = window.__bookingCalendarFocus;

                if (!date) {
                    return;
                }

                delete window.__bookingCalendarFocus;
                this.$nextTick(() => this.focusDate(date));
            },
        }"
        x-init="restoreFocus()"
    >
        <div class="flex items-center justify-between gap-2">
            <button
                type="button"
                x-on:click="moveMonth(-1)"
                x-bind:disabled="!canGoPrevious"
                x-bind:aria-disabled="canGoPrevious ? null : 'true'"
                aria-label="{{ __('tour.booking.calendar.previous_month') }}"
                class="inline-flex h-8 w-8 items-center justify-center rounded-md text-slate-700 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 disabled:cursor-not-allowed disabled:opacity-40"
            >
                <span aria-hidden="true">&larr;</span>
            </button>

            <p class="text-sm font-semibold text-slate-900" aria-live="polite" x-text="monthLabel"></p>

            <button
                type="button"
                x-on:click="moveMonth(1)"
                x-bind:disabled="!canGoNext"
                x-bind:aria-disabled="canGoNext ? null : 'true'"
                aria-label="{{ __('tour.booking.calendar.next_month') }}"
                class="inline-flex h-8 w-8 items-center justify-center rounded-md text-slate-700 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 disabled:cursor-not-allowed disabled:opacity-40"
            >
                <span aria-hidden="true">&rarr;</span>
            </button>
        </div>

        <div
            role="grid"
            aria-label="{{ __('tour.booking.calendar.label') }}"
            x-ref="grid"
            class="mt-2 space-y-1"
        >
            <div role="row" class="grid grid-cols-7 gap-1">
                <template x-for="weekday in weekdays" :key="weekday">
                    <span role="columnheader" class="py-1 text-center text-xs font-medium text-slate-500" x-text="weekday"></span>
                </template>
            </div>

            <template x-for="(week, index) in weeks" :key="index">
                <div role="row" class="grid grid-cols-7 gap-1">
                    <template x-for="cell in week" :key="cell.key">
                        <div
                            role="gridcell"
                            class="flex min-w-0 items-center justify-center"
                            x-bind:aria-current="cell.today ? 'date' : null"
                        >
                            <template x-if="cell.date">
                                <button
                                    type="button"
                                    x-bind:data-date="cell.date"
                                    x-bind:aria-label="cell.available ? cell.label : null"
                                    x-bind:aria-disabled="cell.available ? null : 'true'"
                                    x-bind:disabled="!cell.available"
                                    x-bind:tabindex="cell.date === tabStopDate ? 0 : -1"
                                    x-bind:class="dayClasses(cell)"
                                    x-on:click="select(cell.date)"
                                    x-on:keydown="handleKey($event)"
                                    class="flex h-9 w-full items-center justify-center rounded-md text-sm font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 disabled:cursor-not-allowed disabled:border-transparent disabled:text-slate-300"
                                    x-text="cell.day"
                                ></button>
                            </template>

                            <template x-if="!cell.date">
                                <span aria-hidden="true"></span>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>
</fieldset>
