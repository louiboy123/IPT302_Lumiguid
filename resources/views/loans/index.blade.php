<x-layouts.app title="Loans">
    <div class="flex flex-col gap-5">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">Loans</h1>
            <p class="mt-2 text-sm text-stone-600 dark:text-stone-400">
                {{ number_format($loans->total()) }} {{ Str::plural('loan', $loans->total()) }}
            </p>
        </div>

        <form method="GET" action="{{ route('loans.index') }}" class="flex flex-wrap items-end justify-end gap-3">
            <div class="w-full sm:w-56">
                <label for="type" class="mb-2 block text-sm font-medium text-stone-700 dark:text-stone-300">
                    Filter Type
                </label>
                <select name="type" id="type"
                    class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-900">
                    <option value="">All Types</option>
                    <option value="daily" @selected($selectedType === 'daily')>Daily</option>
                    <option value="weekly" @selected($selectedType === 'weekly')>Weekly</option>
                    <option value="monthly" @selected($selectedType === 'monthly')>Monthly</option>
                </select>
            </div>
            <button type="submit"
                class="rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">
                Filter
            </button>
            @if ($selectedType)
                <a href="{{ route('loans.index') }}"
                    class="rounded-lg border border-stone-300 px-5 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-100 dark:border-stone-700 dark:text-stone-300 dark:hover:bg-stone-800">
                    Reset
                </a>
            @endif
        </form>

        <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white dark:border-stone-800 dark:bg-stone-900">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <caption class="sr-only">Loan directory</caption>
                <thead class="border-b border-stone-200 bg-stone-50 text-stone-700 dark:border-stone-800 dark:bg-stone-900 dark:text-stone-300">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">ID</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Debtor</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Type</th>
                        <th scope="col" class="px-5 py-3 text-center font-semibold">Term</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold">Principal</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold">Balance</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold"><span class="sr-only">View</span>#</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200 dark:divide-stone-800">
                    @forelse ($loans as $loan)
                        <tr class="hover:bg-stone-50 dark:hover:bg-stone-800/50">
                            <td class="px-5 py-4 font-medium">
                                <a href="{{ route('loans.show', $loan) }}" class="text-teal-800 hover:underline dark:text-teal-300">
                                    {{ $loan->id }}
                                </a>
                            </td>
                            <th scope="row" class="px-5 py-4 font-semibold">
                                <a href="{{ route('debtor.show', $loan->debtor) }}" class="hover:underline">
                                    {{ $loan->debtor->fname }} {{ $loan->debtor->lname }}
                                </a>
                            </th>
                            <td class="px-5 py-4 capitalize">{{ $loan->type }}</td>
                            <td class="px-5 py-4 text-center tabular-nums">{{ $loan->terms }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">₱{{ number_format($loan->principal, 2) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums">
                                ₱{{ number_format($loan->outstanding_balance ?? 0, 2) }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('loans.show', $loan) }}"
                                    aria-label="View loan {{ $loan->id }}"
                                    class="rounded-lg bg-teal-50 px-3 py-2 font-semibold text-teal-800 hover:bg-teal-100 dark:bg-teal-950 dark:text-teal-200 dark:hover:bg-teal-900">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-stone-600 dark:text-stone-400">
                                No loans to display.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $loans->links() }}
    </div>
</x-layouts.app>
