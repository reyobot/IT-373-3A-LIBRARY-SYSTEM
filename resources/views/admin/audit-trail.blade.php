@extends('layouts.app')
@section('title', 'Audit Trail')
@section('page-title', 'Audit trail')
@section('subtitle', 'Review who made changes and when.')
@section('header-actions')
    <a class="button-secondary" href="{{ route('admin.dashboard') }}">Back to dashboard</a>
@endsection
@section('content')
    <section class="panel table-panel">
        <div class="panel-heading">
            <h2>Recent activity</h2>
        </div>
        @if ($auditLogs->isEmpty())
            <p class="empty-state">No staff activity has been recorded yet.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr><th>Date and time</th><th>Performed by</th><th>Activity</th><th>Details</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($auditLogs as $auditLog)
                            <tr>
                                <td>{{ $auditLog->created_at->format('M j, Y g:i A') }}</td>
                                <td>{{ $auditLog->actor?->name ?? 'Deleted account' }}</td>
                                <td>{{ $auditLog->action }}</td>
                                <td>{{ $auditLog->description }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $auditLogs->links('pagination.library') }}
        @endif
    </section>
@endsection
