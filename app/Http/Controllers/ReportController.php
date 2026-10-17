<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Order;
use App\Models\Expense;
use App\Models\Customer;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function export(Request $request)
    {
        $type = $request->query('type');
        $format = $request->query('format', 'json');
        $filter = $request->query('filter', 'this_month');
        
        // 1. Determine Date Range
        $startDate = null;
        $endDate = Carbon::now();

        switch ($filter) {
            case 'today':
                $startDate = Carbon::today();
                break;
            case 'this_week':
                $startDate = Carbon::now()->startOfWeek();
                break;
            case 'this_month':
                $startDate = Carbon::now()->startOfMonth();
                break;
            case 'this_year':
                $startDate = Carbon::now()->startOfYear();
                break;
            case 'custom':
                $startDate = Carbon::parse($request->query('start_date'))->startOfDay();
                $endDate = Carbon::parse($request->query('end_date'))->endOfDay();
                break;
            case 'all_time':
            default:
                $startDate = Carbon::create(2000, 1, 1);
                break;
        }

        // 2. Fetch Data Based on Report Type
        $data = $this->getReportData($type, $startDate, $endDate);
        $businessName = Setting::where('key', 'business_name')->value('value') ?? 'FreshMark Dry Cleaners';

        $reportTitle = ucwords(str_replace('_', ' ', $type)) . ' Report';
        $filename = $type . '_' . Carbon::now()->format('Y_m_d_His');

        // 3. Export Logic
        if ($format === 'json') {
            return response()->json($data);
        }

        if ($format === 'csv') {
            return $this->generateCSV($data['headers'], $data['rows'], $filename . '.csv');
        }

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf', [
                'title' => $reportTitle,
                'businessName' => $businessName,
                'startDate' => $startDate->format('d M Y'),
                'endDate' => $endDate->format('d M Y'),
                'headers' => $data['headers'],
                'rows' => $data['rows'],
                'summary' => $data['summary'] ?? []
            ]);
            return $pdf->download($filename . '.pdf');
        }

        return response()->json(['error' => 'Invalid format'], 400);
    }

    private function getReportData($type, $startDate, $endDate)
    {
        $headers = [];
        $rows = [];
        $summary = [];

        if ($type === 'sales_summary') {
            $headers = ['Order ID', 'Customer', 'Date', 'Payment Method', 'Amount (KES)'];
            
            // Eager load customer relationship
            $orders = Order::with('customer')
                           ->whereBetween('created_at', [$startDate, $endDate])
                           ->where('payment_status', 'paid')
                           ->get();
            
            $totalRevenue = 0;
            foreach ($orders as $order) {
                $customerName = $order->customer ? $order->customer->name : 'Walk-in';
                
                $rows[] = [
                    $order->order_number,
                    $customerName,
                    $order->created_at->format('Y-m-d H:i'),
                    ucfirst($order->payment_method ?? 'Cash'),
                    number_format($order->total_amount ?? 0, 2)
                ];
                $totalRevenue += ($order->total_amount ?? 0);
            }
            $summary = ['Total Revenue' => 'KES ' . number_format($totalRevenue, 2)];
        } 
        elseif ($type === 'profit_loss') {
            $headers = ['Category', 'Type', 'Date', 'Amount (KES)'];
            
            $revenue = Order::whereBetween('created_at', [$startDate, $endDate])
                            ->where('payment_status', 'paid')
                            ->sum('total_amount');
                            
            $expenses = Expense::whereBetween('created_at', [$startDate, $endDate])->get();
            
            $totalExpenses = 0;
            $rows[] = ['Total Operating Revenue', 'Income', '-', number_format($revenue, 2)];
            
            foreach ($expenses as $exp) {
                $rows[] = [$exp->category ?? 'General Expense', 'Expense', $exp->created_at->format('Y-m-d'), number_format($exp->amount, 2)];
                $totalExpenses += $exp->amount;
            }
            
            $netProfit = $revenue - $totalExpenses;
            $summary = [
                'Total Revenue' => 'KES ' . number_format($revenue, 2),
                'Total Expenses' => 'KES ' . number_format($totalExpenses, 2),
                'Net Profit' => 'KES ' . number_format($netProfit, 2)
            ];
        }
        elseif ($type === 'debtors') {
            $headers = ['Order ID', 'Customer', 'Phone', 'Date', 'Balance Due (KES)'];
            
            // Eager load customer relationship
            $orders = Order::with('customer')
                           ->whereBetween('created_at', [$startDate, $endDate])
                           ->where('payment_status', '!=', 'paid')
                           ->get();
            
            $totalDebt = 0;
            foreach ($orders as $order) {
                $customerName = $order->customer ? $order->customer->name : 'Walk-in';
                $customerPhone = $order->customer ? $order->customer->phone : 'N/A';
                
                // Since there is no partial payment column, unpaid means full amount is due
                $due = $order->total_amount ?? 0;
                
                $rows[] = [
                    $order->order_number,
                    $customerName,
                    $customerPhone,
                    $order->created_at->format('Y-m-d'),
                    number_format($due, 2)
                ];
                $totalDebt += $due;
            }
            $summary = ['Total Outstanding Debt' => 'KES ' . number_format($totalDebt, 2)];
        }
        elseif ($type === 'tax_vat') {
            $headers = ['Order ID', 'Date', 'Taxable Amount (KES)', 'VAT (16%) (KES)'];
            $orders = Order::whereBetween('created_at', [$startDate, $endDate])
                           ->where('payment_status', 'paid')
                           ->get();
            
            $totalTaxable = 0;
            $totalVat = 0;
            foreach ($orders as $order) {
                $amount = $order->total_amount ?? 0;
                $taxable = $amount / 1.16; // Standard 16% VAT calculation
                $vat = $amount - $taxable;
                
                $rows[] = [
                    $order->order_number,
                    $order->created_at->format('Y-m-d'),
                    number_format($taxable, 2),
                    number_format($vat, 2)
                ];
                $totalTaxable += $taxable;
                $totalVat += $vat;
            }
            $summary = [
                'Total Taxable Sales' => 'KES ' . number_format($totalTaxable, 2),
                'Total VAT Collected' => 'KES ' . number_format($totalVat, 2)
            ];
        }
        elseif ($type === 'uncollected') {
            $headers = ['Order ID', 'Customer', 'Phone', 'Ready Since', 'Days Pending'];
            
            $orders = Order::with('customer')
                           ->where('status', 'ready')
                           ->where('updated_at', '<', Carbon::now()->subDays(30))
                           ->get();

            foreach ($orders as $order) {
                $customerName = $order->customer ? $order->customer->name : 'Walk-in';
                $customerPhone = $order->customer ? $order->customer->phone : 'N/A';
                
                $rows[] = [
                    $order->order_number,
                    $customerName,
                    $customerPhone,
                    $order->updated_at->format('Y-m-d'),
                    $order->updated_at->diffInDays(Carbon::now()) . ' days'
                ];
            }
        }
        elseif ($type === 'service_popularity') {
            $headers = ['Pricing Rule / Service ID', 'Total Items Processed', 'Revenue Generated (KES)'];
            
            // Queries the order_items table securely using standard DB aggregation
            $items = DB::table('order_items')
                       ->whereBetween('created_at', [$startDate, $endDate])
                       ->select('pricing_rule_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_rev'))
                       ->groupBy('pricing_rule_id')
                       ->orderByDesc('total_rev')
                       ->get();
            
            foreach ($items as $item) {
                $rows[] = [
                    'Pricing Rule #' . $item->pricing_rule_id, 
                    $item->total_qty, 
                    number_format($item->total_rev, 2)
                ];
            }
        }
        elseif ($type === 'top_customers') {
            $headers = ['Customer Name', 'Phone', 'Total Orders', 'Total Spent (KES)'];
            
            $customers = Customer::withCount(['orders' => function($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate]);
            }])->withSum(['orders' => function($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate]);
            }], 'total_amount')
            ->orderByDesc('orders_sum_total_amount')
            ->get();

            foreach ($customers as $cust) {
                if (($cust->orders_sum_total_amount ?? 0) > 0) {
                    $rows[] = [
                        $cust->name,
                        $cust->phone ?? 'N/A',
                        $cust->orders_count,
                        number_format($cust->orders_sum_total_amount, 2)
                    ];
                }
            }
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
            'summary' => $summary
        ];
    }

    private function generateCSV($headers, $rows, $filename)
    {
        $headers_array = [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename=' . $filename,
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function() use ($headers, $rows) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            foreach ($rows as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return Response::stream($callback, 200, $headers_array);
    }
}