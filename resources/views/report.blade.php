<x-auth.layout title="Report a Problem" heading="Report" subtitle="Tell us what went wrong" :with-bottom-nav="true">
    <x-slot:styles>
        <style>
            .report-status { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; background: rgba(40, 120, 50, .35); border: 1px solid #7dff8a; color: #d7ffd9; font-size: 14px; text-align: center; }
            .report-label { display: block; margin: 4px 2px 6px; font-size: 13px; font-weight: 600; color: var(--cream); }
            .report-input { width: 100%; padding: 11px 12px; border-radius: 12px; border: 1.5px solid rgba(245, 200, 66, .55); background: rgba(0, 0, 0, .4); color: #fff; font: inherit; font-size: 14px; }
            .report-input:focus { outline: none; border-color: var(--gold-2); box-shadow: 0 0 0 3px rgba(245, 200, 66, .2); }
            .report-input option { background: #2b0506; }
            textarea.report-input { min-height: 120px; resize: vertical; line-height: 1.45; }
            .report-input.has-error { border-color: var(--error); }
            .report-hint { margin-top: 4px; font-size: 11.5px; color: var(--text-soft); opacity: .8; }
            .report-form .btn-gold { margin-top: 6px; }
            .report-section { margin-top: 22px; }
            .report-section h3 { margin-bottom: 8px; font-size: 15px; color: var(--gold-2); }
            .report-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 6px; }
            .report-list li { padding: 9px 11px; border-radius: 10px; background: rgba(0, 0, 0, .3); font-size: 13px; color: var(--text-soft); }
            .report-list .head { display: flex; justify-content: space-between; gap: 10px; font-weight: 600; color: var(--cream); }
            .report-list .state { flex-shrink: 0; font-size: 11.5px; }
            .report-list .state.open { color: #ffd36b; }
            .report-list .state.resolved { color: #7dff8a; }
            .report-list .meta { display: block; font-size: 11.5px; opacity: .75; }
            .report-list .message { margin-top: 4px; overflow-wrap: anywhere; white-space: pre-line; }
            .report-list .reply { margin-top: 6px; padding: 6px 8px; border-left: 3px solid var(--gold-2); border-radius: 6px; background: rgba(245, 200, 66, .08); }
            .report-list .reply b { color: var(--gold-2); }
            .report-empty { font-size: 13px; color: var(--text-soft); opacity: .8; }
        </style>
    </x-slot:styles>

    @if (session('status'))
        <p class="report-status" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('report.store') }}" class="auth-form report-form">
        @csrf

        <div>
            <label class="report-label" for="category">What is it about?</label>
            <select id="category" name="category" @class(['report-input', 'has-error' => $errors->has('category')]) required>
                <option value="" disabled @selected(old('category') === null)>Choose a problem type</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->value }}" @selected(old('category') === $category->value)>{{ $category->label() }}</option>
                @endforeach
            </select>
            @error('category')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="report-label" for="message">Describe the problem</label>
            <textarea id="message" name="message" @class(['report-input', 'has-error' => $errors->has('message')]) minlength="10" maxlength="1000" required placeholder="e.g. My deposit with UTR 123456789012 is still pending">{{ old('message') }}</textarea>
            <p class="report-hint">Add the round number or UTR if it helps. Don't share passwords or real bank details.</p>
            @error('message')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn-gold">
            <span>Send report</span>
        </button>
    </form>

    <section class="report-section">
        <h3>Your reports</h3>
        @if ($reports->isEmpty())
            <p class="report-empty">You haven't reported anything yet.</p>
        @else
            <ul class="report-list">
                @foreach ($reports as $report)
                    <li>
                        <span class="head">
                            {{ $report->category->label() }}
                            <span @class(['state', 'open' => $report->isOpen(), 'resolved' => ! $report->isOpen()])>{{ $report->isOpen() ? 'Open' : 'Resolved' }}</span>
                        </span>
                        <span class="meta">{{ $report->created_at->format('d M, h:i A') }}</span>
                        <p class="message">{{ $report->message }}</p>
                        @if ($report->admin_reply)
                            <p class="reply"><b>Admin:</b> {{ $report->admin_reply }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <p class="switch-link">
        <a href="{{ route('help') }}">Help Center</a>
    </p>
</x-auth.layout>
