<?php

/*
 * UpdateDealRequest — rules for editing a deal (PUT /api/deals/{deal}).
 * Same rules as creating, so we simply reuse StoreDealRequest's rules and messages.
 */

namespace App\Http\Requests;

class UpdateDealRequest extends StoreDealRequest {}
