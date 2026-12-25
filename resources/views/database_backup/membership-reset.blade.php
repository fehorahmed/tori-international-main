<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Member App activity</title>
    <style>
        body { margin: 2rem auto; padding: 0 1rem; max-width: 48rem; color: #162236; font: 1rem/1.5 system-ui, sans-serif; }
        h1 { line-height: 1.2; }
        pre { overflow: auto; padding: 1rem; border: 1px solid #d7dee8; background: #f5f7fa; border-radius: .4rem; }
        label, input { display: block; margin-bottom: .6rem; }
        input, button { padding: .55rem .75rem; font: inherit; }
        button { color: white; background: #a32128; border: 0; border-radius: .3rem; cursor: pointer; }
        .error { color: #a32128; }
    </style>
</head>
<body>
<main>
    <h1>Reset Member App activity</h1>
    <p>Delete Member App transactions and referral activity, remove linked Accounts postings, and zero savings balances. Agent and member profiles are kept.</p>

    @if ($result)
        <h2 role="status">{{ $result['success'] ? 'Reset completed' : 'Reset did not complete' }}</h2>
        <pre>{{ $result['output'] }}</pre>
    @endif

    <h2>Current preview</h2>
    <pre>{{ $preview }}</pre>

    @if ($errors->any())
        <p class="error" role="alert">{{ $errors->first() }}</p>
    @endif

    @if ($token)
        <form method="POST" action="{{ route('membership.reset-activity.apply') }}">
            @csrf
            <input type="hidden" name="preview_token" value="{{ $token }}">
            <p>Back up the database and stop App, ERP, and queue writes before proceeding. This action cannot be undone from this page.</p>
            <label for="confirmation">Type <strong>RESET</strong> to confirm</label>
            <input id="confirmation" name="confirmation" required autocomplete="off" autocapitalize="characters" pattern="RESET">
            <button type="submit">Permanently reset activity</button>
        </form>
    @endif
</main>
</body>
</html>
