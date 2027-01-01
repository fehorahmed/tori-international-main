@extends('layouts.app')
@section('title', 'User Manual')

@section('content')
    <div lang="bn">
        @if($section)
            <nav class="mb-3" aria-label="ম্যানুয়ালের অবস্থান">
                <a href="{{ route('user-manual') }}">সব মডিউল</a>
                <span aria-hidden="true"> / </span>
                @if($article)
                    <a href="{{ route('user-manual', ['module' => $module]) }}">{{ $section['title'] }}</a>
                @else
                    <span aria-current="page">{{ $section['title'] }}</span>
                @endif
            </nav>
            <div class="row">
                <aside class="col-lg-4 col-xl-3 order-2 order-lg-1">
                    <nav class="list-group mb-3" aria-label="মডিউলের গাইড">
                        @foreach($section['topics'] as $key => $topic)
                            <a href="{{ route('user-manual', ['module' => $module, 'topic' => $key]) }}"
                               @class(['list-group-item list-group-item-action', 'active' => $topic === $article])
                               @if($topic === $article) aria-current="page" @endif>
                                {{ $topic['title'] }}
                            </a>
                        @endforeach
                    </nav>
                </aside>
                <div class="col-lg-8 col-xl-9 order-1 order-lg-2">
                    <article class="card">
                        <div class="card-body">
                            <h2 class="h4 mb-3">{{ $article['title'] ?? $section['title'] }}</h2>
                            @if($article)
                                @if($guide)
                                    <ol class="pl-4">
                                        @foreach($guide as $step)
                                            <li class="mb-2">{{ $step }}</li>
                                        @endforeach
                                    </ol>
                                @elseif(str_contains(strtolower($article['title']), 'dashboard'))
                                    <p>{{ $moduleGuide ?? 'ওয়ার্কস্পেস থেকে প্রয়োজনীয় কাজের পেজ বা রিপোর্ট খুলুন।' }}</p>
                                    <ol class="pl-4">
                                        <li class="mb-2">হেডারে সক্রিয় শাখা যাচাই করুন।</li>
                                        <li>সংশ্লিষ্ট কার্ড বা তালিকা খুলে বিস্তারিত রেকর্ড মিলিয়ে নিন।</li>
                                    </ol>
                                @elseif(str_contains(strtolower($article['title']), 'report'))
                                    <ol class="pl-4">
                                        <li class="mb-2">রিপোর্টে যে ফিল্টারগুলো আছে, সেখান থেকে প্রযোজ্য শাখা, তারিখ ও রেকর্ড বাছুন।</li>
                                        <li class="mb-2">Search বা View Report থাকলে চালান। ফলাফল ফাঁকা হলে ফিল্টার ও সময়সীমা মিলিয়ে দেখুন।</li>
                                        <li>প্রিন্ট বা এক্সপোর্ট অপশন থাকলে ফলাফল ও মোট যাচাই করার পর ব্যবহার করুন।</li>
                                    </ol>
                                @else
                                    <p>{{ $moduleGuide ?? 'সক্রিয় শাখা ও নিজের অনুমতি অনুযায়ী এই পেজে কাজ করুন।' }}</p>
                                    <ol class="pl-4">
                                        <li class="mb-2">পেজে সার্চ বা ফিল্টার থাকলে প্রথমে সঠিক রেকর্ড খুঁজুন।</li>
                                        <li class="mb-2">নতুন রেকর্ড বা সম্পাদনার অপশন থাকলে প্রয়োজনীয় তথ্য পূরণ করে সেভের আগে মিলিয়ে নিন।</li>
                                        <li>পরিবর্তনের পর তালিকা বা বিস্তারিত পেজে রেকর্ডের অবস্থা যাচাই করুন।</li>
                                    </ol>
                                @endif
                                <a class="btn btn-primary" href="{{ $article['url'] }}">
                                    {{ $article['title'] }} খুলুন <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i>
                                </a>
                            @else
                                <p>{{ $moduleGuide ?? 'এই ওয়ার্কস্পেসের অধীনে আপনার জন্য উপলভ্য পেজগুলোর গাইড তালিকায় আছে।' }}</p>
                                <p class="mb-0">তালিকা থেকে যে কাজটি করতে চান, তার গাইডটি খুলুন।</p>
                            @endif
                        </div>
                    </article>
                </div>
            </div>
        @else
            <div class="card">
                <div class="card-body">
                    <h2 class="h4">কোন কাজের গাইড খুঁজছেন?</h2>
                    <p class="text-muted">মডিউল বা পেজের নাম দিয়ে খুঁজুন। কাজের পেজ থেকে দ্রুত গাইড খুলতে উপরের বই আইকন ব্যবহার করুন।</p>
                    @if($from)
                        <p class="small text-muted" role="status">এই পেজের সরাসরি গাইড পাওয়া যায়নি। সংশ্লিষ্ট মডিউল নিচ থেকে খুলুন।</p>
                    @endif
                    <form action="{{ route('user-manual') }}" method="get" class="form-inline">
                        <label for="manual-search" class="sr-only">গাইড খুঁজুন</label>
                        <input id="manual-search" name="q" type="search" maxlength="120" value="{{ $search }}"
                               class="form-control mr-2 mb-2" placeholder="যেমন: Stock Report">
                        <button type="submit" class="btn btn-primary mb-2">খুঁজুন</button>
                        @if($search !== '')
                            <a href="{{ route('user-manual') }}" class="btn btn-link mb-2">সব দেখুন</a>
                        @endif
                    </form>
                </div>
            </div>
            <div class="row">
                @forelse($sections as $key => $entry)
                    <div class="col-md-6 col-xl-4 mb-3">
                        <section class="card h-100 mb-0">
                            <div class="card-body">
                                <h3 class="h5">
                                    <a href="{{ route('user-manual', ['module' => $key]) }}">{{ $entry['title'] }}</a>
                                </h3>
                                <ul class="pl-3 mb-0">
                                    @foreach(array_slice($entry['topics'], 0, $search === '' ? 3 : null, true) as $id => $topic)
                                        <li><a href="{{ route('user-manual', ['module' => $key, 'topic' => $id]) }}">{{ $topic['title'] }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        </section>
                    </div>
                @empty
                    <p class="col text-muted">কোনো গাইড পাওয়া যায়নি। অন্য নামে খুঁজুন বা আপনার মডিউলের অনুমতি যাচাই করুন।</p>
                @endforelse
            </div>
        @endif
    </div>
@endsection
