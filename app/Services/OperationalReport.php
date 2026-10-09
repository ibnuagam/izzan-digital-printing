<?php

namespace App\Services;

use App\Models\Material;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockMovement;
use Carbon\CarbonImmutable;

class OperationalReport
{
    public static function build(string $from, string $to): array
    {
        $start = CarbonImmutable::parse($from, 'Asia/Jakarta')->startOfDay();
        $end = CarbonImmutable::parse($to, 'Asia/Jakarta')->endOfDay();
        $storage = config('app.timezone', 'UTC');
        $bounds = [$start->timezone($storage)->format('Y-m-d H:i:s'), $end->timezone($storage)->format('Y-m-d H:i:s')];
        $monthly = $start->diffInDays($end) > 62;
        $trend = [];
        for ($date = $monthly ? $start->startOfMonth() : $start; $date <= $end; $date = $monthly ? $date->addMonth() : $date->addDay()) {
            $key = $date->format($monthly ? 'Y-m' : 'Y-m-d');
            $trend[$key] = ['label' => $date->format($monthly ? 'M Y' : 'd M'), 'count' => 0];
        }
        $result = ['from' => $from, 'to' => $to, 'orders' => 0, 'accepted' => '0.00', 'receipts' => '0.00', 'outstanding' => '0.00', 'outstanding_count' => 0, 'statuses' => array_fill_keys(array_keys(Order::STATUSES), 0)];
        $services = [];
        Order::with(['payments' => fn ($q) => $q->where('status', 'verified')->select('id', 'order_id', 'amount')])->whereBetween('created_at', $bounds)->chunkById(200, function ($orders) use (&$result, &$services, &$trend, $monthly) {
            foreach ($orders as $order) {
                $result['orders']++;
                $result['statuses'][$order->status]++;
                $key = $order->created_at->timezone('Asia/Jakarta')->format($monthly ? 'Y-m' : 'Y-m-d');
                $trend[$key]['count']++;
                if ($order->status !== 'cancelled') {
                    $serviceKey = $order->service_id.'|'.$order->service_name.'|'.$order->unit;
                    $services[$serviceKey] ??= ['name' => $order->service_name, 'unit' => $order->unit, 'orders' => 0, 'quantity' => '0.0000', 'volume' => '0.0000'];
                    $services[$serviceKey]['orders']++;
                    $services[$serviceKey]['quantity'] = bcadd($services[$serviceKey]['quantity'], (string) $order->quantity, 4);
                    $services[$serviceKey]['volume'] = bcadd($services[$serviceKey]['volume'], $order->volume, 4);
                }
                if (in_array($order->status, ['confirmed', 'processing', 'completed', 'shipped', 'collected'], true) && $order->final_total !== null) {
                    $result['accepted'] = bcadd($result['accepted'], $order->final_total, 2);
                    $paid = '0.00';
                    foreach ($order->payments as $payment) {
                        $paid = bcadd($paid, $payment->amount, 2);
                    }$remaining = bcsub($order->final_total, $paid, 2);
                    if (bccomp($remaining, '0', 2) > 0) {
                        $result['outstanding'] = bcadd($result['outstanding'], $remaining, 2);
                        $result['outstanding_count']++;
                    }
                }
            }
        });
        foreach (Payment::where('status', 'verified')->whereBetween('reviewed_at', $bounds)->select('id', 'amount')->cursor() as $payment) {
            $result['receipts'] = bcadd($result['receipts'], $payment->amount, 2);
        }
        $usage = [];
        foreach (StockMovement::where('type', 'usage')->whereBetween('occurred_on', [$from, $to])->doesntHave('reversal')->select('id', 'material_id', 'material_name', 'unit', 'quantity', 'waste')->cursor() as $row) {
            $key = $row->material_id.'|'.$row->unit;
            $usage[$key] ??= ['name' => $row->material_name, 'unit' => $row->unit, 'quantity' => '0.0000', 'waste' => '0.0000', 'total' => '0.0000'];
            $usage[$key]['quantity'] = bcadd($usage[$key]['quantity'], $row->quantity, 4);
            $usage[$key]['waste'] = bcadd($usage[$key]['waste'], $row->waste, 4);
            $usage[$key]['total'] = bcadd($usage[$key]['total'], bcadd($row->quantity, $row->waste, 4), 4);
        }
        usort($services, fn ($a, $b) => ($b['orders'] <=> $a['orders']) ?: strcmp($a['name'], $b['name']));
        usort($usage, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $result + ['services' => $services, 'usage' => $usage, 'trend' => array_values($trend), 'monthly' => $monthly, 'pending_proofs' => Payment::where('status', 'pending')->count(), 'low_count' => Material::where('is_active', true)->whereColumn('stock', '<=', 'minimum_stock')->count(), 'low_materials' => Material::where('is_active', true)->whereColumn('stock', '<=', 'minimum_stock')->orderBy('stock')->limit(8)->get(), 'recent_orders' => Order::whereBetween('created_at', $bounds)->latest('id')->limit(8)->get()];
    }
}
