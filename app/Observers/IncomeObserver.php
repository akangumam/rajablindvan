<?php

namespace App\Observers;

use App\Models\Income;
use App\Models\HistoryRecord;

class IncomeObserver
{
    /**
     * Handle the Income "created" event.
     */
    public function created(Income $income): void
    {
        if ($income->vehicle_id) {
            HistoryRecord::createFromIncome($income);
            $income->vehicle?->syncOdometer();
        }
    }

    /**
     * Handle the Income "updated" event.
     */
    public function updated(Income $income): void
    {
        $history = HistoryRecord::where('related_id', $income->id)
            ->where('related_type', 'App\Models\Income')
            ->first();

        if ($history) {
            $history->update([
                'vehicle_id'  => $income->vehicle_id,
                'type'        => 'income',
                'title'       => $income->type ?? 'Pendapatan',
                'description' => $income->notes ?? $income->description,
                'cost'        => $income->amount,
                'odometer'    => $income->odometer ?? null,
                'date'        => $income->income_date,
                'extra_data'  => array_filter([
                    'income_type'    => $income->type,
                    'payment_method' => $income->payment_method ?: null,
                    'time'           => $income->income_time,
                    'user_id'        => $income->user_id,
                    'customer_id'    => $income->customer_id,
                    'customer_name'  => $income->customer_id ? \App\Models\Customer::where('id', $income->customer_id)->value('name') : null,
                ], fn ($v) => $v !== null),
            ]);
        }

        $income->vehicle?->syncOdometer();
    }

    /**
     * Handle the Income "deleted" event.
     */
    public function deleted(Income $income): void
    {
        HistoryRecord::where('related_id', $income->id)
            ->where('related_type', 'App\Models\Income')
            ->delete();

        $income->vehicle?->syncOdometer();
    }
}

