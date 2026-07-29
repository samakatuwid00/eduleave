{{--
  Page-arrival skeleton.

  Place it as the FIRST CHILD of .page-wrapper — style.css already gives that
  element `position: relative`, and the skeleton positions itself against it to
  cover the content region without covering the header or sidebar.

      <div class="page-wrapper">
        @include('components.skeleton', ['variant' => 'table'])

  Parameters
    variant  dashboard | table | leave-card | panel   (default: panel)
    rows     placeholder row count for the table variants (default: 8)
    notice   draw a dismissible-alert bar above the header (default: false)

  Styling: public/assets/css/eduleave-skeleton.css
  Behaviour: public/assets/js/eduleave-skeleton.js
--}}

@php
    $variant = $variant ?? 'panel';
    $rows = $rows ?? 8;
    $notice = $notice ?? false;
@endphp

<div class="skeleton" data-skeleton="{{ $variant }}" data-skeleton-label="{{ __('Loading page content') }}">
    {{-- Deliberately empty. A live region only announces CHANGES to its
         contents, so text present in the initial HTML is generally never spoken.
         eduleave-skeleton.js writes the label in once the region is
         established, which is a change and does announce. --}}
    <span class="skeleton-label" role="status" aria-live="polite"></span>

    {{-- The blocks are decoration; the label above is the only thing a screen
         reader should reach. --}}
    <div aria-hidden="true">
        @if ($notice)
            <div class="sk sk-alert"></div>
        @endif

        @switch($variant)
            @case('dashboard')
                <div class="skeleton-head">
                    <div class="sk sk-title"></div>
                    <div class="sk sk-crumb"></div>
                </div>

                <div class="skeleton-tiles">
                    @for ($i = 0; $i < 4; $i++)
                        <div class="sk-card sk-tile">
                            <div class="sk sk-tile-icon"></div>
                            <div class="sk-tile-text">
                                <div class="sk sk-line"></div>
                                <div class="sk sk-line"></div>
                            </div>
                        </div>
                    @endfor
                </div>

                <div class="sk-card">
                    <div class="sk sk-title"></div>
                    <div class="sk sk-thead"></div>
                    @for ($i = 0; $i < 5; $i++)
                        <div class="sk sk-row"></div>
                    @endfor
                </div>
                @break

            @case('table')
                <div class="skeleton-head">
                    <div class="sk sk-title"></div>
                </div>

                <div class="skeleton-toolbar">
                    <div class="sk sk-toolbar-left"></div>
                    <div class="sk sk-toolbar-right"></div>
                </div>

                <div class="sk-card">
                    <div class="sk sk-thead"></div>
                    @for ($i = 0; $i < $rows; $i++)
                        <div class="sk sk-row"></div>
                    @endfor
                </div>
                @break

            @case('leave-card')
                <div class="skeleton-head">
                    <div>
                        <div class="sk sk-title"></div>
                        <div class="sk sk-subtitle"></div>
                    </div>
                    <div class="sk sk-crumb"></div>
                </div>

                <div class="skeleton-toolbar">
                    <div class="sk sk-toolbar-left"></div>
                    <div class="sk sk-toolbar-right"></div>
                </div>

                <div class="sk-card skeleton-grid">
                    <div class="sk sk-thead"></div>
                    @for ($i = 0; $i < $rows; $i++)
                        <div class="sk sk-row"></div>
                    @endfor
                </div>
                @break

            @default
                <div class="skeleton-head">
                    <div class="sk sk-title"></div>
                </div>

                <div class="sk-card">
                    <div class="sk sk-line" style="width: 90%;"></div>
                    <div class="sk sk-line" style="width: 75%;"></div>
                    <div class="sk sk-line" style="width: 82%;"></div>
                </div>
        @endswitch
    </div>
</div>

<script src="{{ asset('assets/js/eduleave-skeleton.js') }}"></script>
