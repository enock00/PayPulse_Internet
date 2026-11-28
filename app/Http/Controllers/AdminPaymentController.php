<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;

class AdminPaymentController extends Controller
{
    /**
     * Display payments with search, filters and pagination.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        $status = $request->input('status');

        $activationStatus = $request->input('activation_status');

        // Only accept payment statuses used by this application.
        $allowedStatuses = [
            'pending',
            'paid',
            'failed',
        ];

        // Only accept activation statuses used by the activation service.
        $allowedActivationStatuses = [
            'pending',
            'processing',
            'active',
            'failed',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        if (!in_array($activationStatus, $allowedActivationStatuses, true)) {
            $activationStatus = '';
        }

        $payments = Payment::query()
            ->with([
                'customer',
                'wifiPackage',
                'subscription',
            ])
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('mpesa_receipt_number', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($customerQuery) use ($search) {
                            $customerQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($activationStatus, function ($query, $activationStatus) {
                $query->where('activation_status', $activationStatus);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.payments.index', compact(
            'payments',
            'search',
            'status',
            'activationStatus'
        ));
    }

    /**
     * Display complete details of an individual payment.
     */
    public function show(Payment $payment)
    {
        $payment->load([
            'customer',
            'wifiPackage',
            'subscription',
        ]);

        return view('admin.payments.show', compact('payment'));
    }
}