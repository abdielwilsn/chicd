<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEnquiryRequest;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

class EnquiryController extends Controller
{
    /**
     * Store an enquiry sent from a public website form and notify the inbox
     * that handles its type.
     */
    public function store(StoreEnquiryRequest $request): RedirectResponse
    {
        $enquiry = Enquiry::create($request->safe()->except('website'));

        $inbox = $enquiry->type->isForSupport() ? config('chicd.support_email') : config('chicd.admin_email');

        Mail::to($inbox)->queue(new EnquiryReceived($enquiry));

        return back();
    }
}
