@extends('layouts.app')

@section('title', 'Users')

@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Users</h1>
        <p class="text-body-secondary mb-0">Who can log in, and what they're allowed to do.</p>
    </div>
    <a href="{{ route('users.create') }}" class="btn btn-primary">+ Add user</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th><span class="visually-hidden">Actions</span></th>
            </tr>
            </thead>
            <tbody>
            @foreach ($users as $user)
                <tr @class(['text-body-secondary' => ! $user->is_active])>
                    <td class="fw-semibold">
                        {{ $user->name }}
                        @if ($user->is(auth()->user())) <span class="badge text-bg-light border ms-1">You</span> @endif
                    </td>
                    <td>{{ $user->email }}</td>
                    <td><span class="text-uppercase small fw-semibold">{{ $user->role?->name }}</span></td>
                    <td>
                        @if ($user->is_active)
                            <span class="badge text-bg-success">Active</span>
                        @else
                            <span class="badge text-bg-secondary">Inactive</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        @unless ($user->is(auth()->user()))
                            @include('partials.delete-button', [
                                'action' => route('users.destroy', $user),
                                'confirm' => "Delete user {$user->name}?",
                            ])
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $users->links() }}</div>

<p class="text-body-secondary small mt-3">
    <strong>Admin</strong> manages everything ·
    <strong>Staff</strong> records stock in and out ·
    <strong>Owner</strong> views the dashboard, lists and reports.
</p>
@endsection
