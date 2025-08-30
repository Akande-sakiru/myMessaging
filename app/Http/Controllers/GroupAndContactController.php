<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Group;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Validator;

class GroupAndContactController extends Controller
{
    public function createGroup(Request $request)
    {
        $request->validate([
            'group_name' => 'required|string|max:255|unique:groups,group_name',
            'group_type' => 'required|in:auto_detect,email,phone,both',
        ]);

        $group = Group::create([
            'group_name' => $request->group_name,
            'group_type' => $request->group_type,
            'status'     => 'active',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Group created successfully.',
            'group'   => $group,
        ], 201);
    }

    public function getAllGroup(Request $request)
    {
        $groups = Group::all();

        return response()->json([
            'status'  => 'success',
            'message' => 'Groups retrieved successfully.',
            'groups'  => $groups,
        ], 200);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file'       => 'required|file|mimes:csv,xlsx,xls',
            'group_id'   => 'nullable|exists:groups,id',
            'group_name' => 'nullable|string|max:255',
            'group_type' => 'nullable|in:auto_detect,email,phone,both',
        ]);

        // dd($request->all());

        if (!$request->group_id) {
            if (!$request->group_name || !$request->group_type) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Either provide group_id OR group_name and group_type.',
                ], 422);
            }

            $group = Group::create([
                'group_name' => $request->group_name,
                'group_type' => $request->group_type,
                'status'     => 'active',
            ]);
        } else {
            $group = Group::findOrFail($request->group_id);
        }

        $groupType = $group->group_type;

        // dd($groupType);


        $rows = Excel::toCollection(null, $request->file('file'))->first();

        if ($rows->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => 'File is empty.'], 400);
        }

        $rows = $rows->skip(1);

        $inserted = 0;
        $skipped  = [];

        foreach ($rows as $index => $row) {
            $fullName = $row[0] ?? null;
            $email    = $row[1] ?? null;
            $phone    = $row[2] ?? null;

            // check the group type
            switch ($groupType) {
                case 'email':
                    if (!$email) {
                        $skipped[] = ["row" => $index + 2, "reason" => "Missing email"];
                        continue 2;
                    }
                    break;
                case 'phone':
                    if (!$phone) {
                        $skipped[] = ["row" => $index + 2, "reason" => "Missing phone"];
                        continue 2;
                    }
                    break;
                case 'both':
                    if (!$email || !$phone) {
                        $skipped[] = ["row" => $index + 2, "reason" => "Missing email or phone"];
                        continue 2;
                    }
                    break;
                case 'auto_detect':
                    if (!$email && !$phone) {
                        $skipped[] = ["row" => $index + 2, "reason" => "No email or phone provided"];
                        continue 2;
                    }
                    break;
            }

            $validator = Validator::make(
                ['email' => $email, 'phone' => $phone],
                [
                    'email' => 'nullable|email|unique:contacts,email',
                    'phone' => 'nullable|string|max:15|unique:contacts,phone',
                ]
            );

            if ($validator->fails()) {
                $skipped[] = [
                    "row"    => $index + 2,
                    "reason" => implode(", ", $validator->errors()->all())
                ];
                continue;
            }

            Contact::create([
                'group_id'  => $group->id,
                'full_name' => $fullName ?? '',
                'email'     => $email,
                'phone'     => $phone,
            ]);
            $inserted++;
        }

        return response()->json([
            'status'         => 'success',
            'message'        => "Contacts imported into group '{$group->group_name}'.",
            'group'          => $group,
            'imported_count' => $inserted,
            'skipped_rows'   => $skipped,
        ]);
    }

    public function getAllContacts(Request $request)
    {
        $contacts = Contact::with('group')->get();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Contacts retrieved successfully.',
            'contacts' => $contacts,
        ], 200);
    }
    public function getContactsByGroup(Request $request, $groupId)
    {
        $contacts = Contact::with('group')->where('group_id', $groupId)->get();

        if ($contacts->isEmpty()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No contacts found for the specified group.',
            ], 404);
        }

        return response()->json([
            'status'   => 'success',
            'message'  => 'Contacts retrieved successfully.',
            'contacts' => $contacts,
        ], 200);
    }

    public function getContactsByGroupTen(Request $request, $groupId)
    {
        $contacts = Contact::with('group')->where('group_id', $groupId)->take(10)->get();

        if ($contacts->isEmpty()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No contacts found for the specified group.',
            ], 404);
        }

        return response()->json([
            'status'   => 'success',
            'message'  => 'Contacts retrieved successfully.',
            'contacts' => $contacts,
        ], 200);
    }

    public function addSingleContact(Request $request)
    {
        $request->validate([
            'full_name'   => 'required',
            'phone'   => 'required|string|max:15|unique:contacts,phone',
            'email'   => 'required|email|unique:contacts,email',
            'group_name' => 'nullable|string|max:255',
            'group_id'   => 'nullable|exists:groups,id',
        ]);

        if (!$request->group_id) {
            if (!$request->group_name) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'group name is required.',
                ], 422);
            }

            $group = Group::create([
                'group_name' => $request->group_name,
                'group_type' => "both",
                'status'     => 'active',
            ]);
        } else {
            $group = Group::where('id', $request->group_id)->first();
        }

        $contact = Contact::create([
            'group_id'  => $group->id,
            'full_name' => $request->full_name,
            'email'     => $request->email,
            'phone'     => $request->phone,
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Contacts created successfully.',
            'contacts' => $contact,
        ], 201);
    }

    public function addBulkContacts(Request $request)
    {
        $request->validate([
            'contacts'   => 'required',
            'group_name' => 'nullable|string|max:255',
            'group_id'   => 'nullable|exists:groups,id',
        ]);

        // Create group if not provided
        if (!$request->group_id) {
            if (!$request->group_name) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Group name is required when no group_id is provided.',
                ], 422);
            }

            $group = Group::create([
                'group_name' => $request->group_name,
                'group_type' => "both",
                'status'     => 'active',
            ]);
        } else {
            $group = Group::findOrFail($request->group_id);
        }

        $contactsD = preg_split('/\r\n|\r|\n/', $request->contacts);
        $contactsDetails = array_map('trim', $contactsD);
        $contactsDetails = array_filter($contactsDetails);

        // dd($contactsDetails);

        $newlyCreated   = [];
        $alreadyExists  = [];

        $seenEmails = [];
        $seenPhones = [];

        foreach ($contactsDetails as $cont) {
            $parts = explode(',', $cont);

            $fullName = $parts[0] ?? null;
            $email    = !empty($parts[1]) ? strtolower(trim($parts[1])) : null;
            $phone    = !empty($parts[2]) ? trim($parts[2]) : null;

            if (!$email && !$phone) {
                continue; // skip if both are missing
            }

            // Skip if already seen in the same request
            if (($email && in_array($email, $seenEmails)) || ($phone && in_array($phone, $seenPhones))) {
                $alreadyExists[] = [
                    'full_name' => $fullName,
                    'email'     => $email,
                    'phone'     => $phone,
                    'reason'    => 'duplicate in request',
                ];
                continue;
            }

            // Check DB for existing contact
            $exists = Contact::where(function ($q) use ($email, $phone) {
                if ($email) {
                    $q->where('email', $email);
                }
                if ($phone) {
                    $q->orWhere('phone', $phone);
                }
            })->exists();

            if ($exists) {
                $alreadyExists[] = [
                    'full_name' => $fullName,
                    'email'     => $email,
                    'phone'     => $phone,
                    'reason'    => 'already in database',
                ];
            } else {
                $contact = Contact::create([
                    'group_id'  => $group->id,
                    'full_name' => $fullName,
                    'email'     => $email,
                    'phone'     => $phone,
                ]);

                $newlyCreated[] = $contact;

                // Mark as seen
                if ($email) $seenEmails[] = $email;
                if ($phone) $seenPhones[] = $phone;
            }
        }

        return response()->json([
            'status'          => true,
            'newly_created'   => $newlyCreated,
            'already_exists'  => $alreadyExists,
            'message'         => 'Contacts processed successfully.',
        ], 201);
    }
}
