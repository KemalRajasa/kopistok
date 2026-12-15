@extends('layouts.app')

@section('title', $user->exists ? 'Edit user' : 'Add user')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <a href="{{ route('users.index') }}" class="small text-decoration-none">&larr; Users</a>
        <h1 class="h3 fw-bold mt-1 mb-3">{{ $user->exists ? 'Edit user' : 'Add user' }}</h1>

        <div class="card">
            <div class="card-body p-4">
                <form method="POST" novalidate
                      action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
                    @csrf
                    @if ($user->exists) @method('PUT') @endif

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="name" class="form-label">Name</label>
                            <input id="name" name="name" type="text" maxlength="255" required autofocus
                                   value="{{ old('name', $user->name) }}"
                                   class="form-control @error('name') is-invalid @enderror">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="email" class="form-label">Email</label>
                            <input id="email" name="email" type="email" maxlength="255" required autocomplete="off"
                                   value="{{ old('email', $user->email) }}"
                                   class="form-control @error('email') is-invalid @enderror">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <fieldset class="mb-3">
                        <legend class="form-label fs-6">Role</legend>
                        @foreach ($roles as $role)
                            <div class="form-check">
                                <input id="role-{{ $role->id }}" name="role_id" type="radio" value="{{ $role->id }}"
                                       class="form-check-input @error('role_id') is-invalid @enderror"
                                       @checked(old('role_id', $user->role_id) == $role->id)
                                       @disabled($isSelf && $role->name !== 'admin')>
                                <label for="role-{{ $role->id }}" class="form-check-label">
                                    <span class="text-capitalize fw-semibold">{{ $role->name }}</span>
                                    <span class="text-body-secondary small">
                                        — {{ ['admin' => 'manages everything', 'staff' => 'records stock in and out', 'owner' => 'views dashboard, lists and reports'][$role->name] ?? '' }}
                                    </span>
                                </label>
                            </div>
                        @endforeach
                        @error('role_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </fieldset>

                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="is_active" value="{{ $isSelf ? 1 : 0 }}">
                        <input id="is_active" name="is_active" type="checkbox" role="switch" value="1"
                               class="form-check-input @error('is_active') is-invalid @enderror"
                               @checked(old('is_active', $user->is_active)) @disabled($isSelf)>
                        <label for="is_active" class="form-check-label">Active (can log in)</label>
                        @error('is_active') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        @if ($isSelf)
                            <div class="form-text">You can't deactivate or demote your own account.</div>
                        @endif
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label for="password" class="form-label">
                                {{ $user->exists ? 'New password' : 'Password' }}
                                @if ($user->exists) <span class="text-body-secondary">(leave blank to keep)</span> @endif
                            </label>
                            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8"
                                   @required(! $user->exists) aria-describedby="password-help"
                                   class="form-control @error('password') is-invalid @enderror">
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div id="password-help" class="form-text">At least 8 characters.</div>
                        </div>
                        <div class="col-sm-6">
                            <label for="password_confirmation" class="form-label">Confirm password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                                   class="form-control">
                        </div>
                    </div>

                    <button class="btn btn-primary">Save user</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
