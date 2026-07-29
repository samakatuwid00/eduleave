<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('assets/images/icons8-leave-48.png') }}" type="image/png">
    <title>Register</title>
    @if (config('services.turnstile.enabled'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/auth-register.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/eduleave-loader.css') }}">
</head>

<body>
    @include('admin.loader')
    <div class="container">
        <!-- Header with Back Icon -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <header style="margin: 0;">Registration</header>
            <a
                href="{{ route('welcome') }}"
                style="
                    display: inline-flex; 
                    align-items: center; 
                    justify-content: center; 
                    width: 40px; 
                    height: 40px; 
                    background-color: #007BFF; 
                    color: white; 
                    border-radius: 50%; 
                    text-decoration: none; 
                    font-size: 18px;
                ">
                <i class="fas fa-arrow-left"></i>
            </a>
        </div>

        <form method="POST" action="{{ route('register') }}" id="registerForm">
            @csrf

            <div class="form first">
                <div class="details personal">
                    <div class="fields">
                        <!-- Full Name -->
                        <div class="input-field">
                            <label>Full Name</label>
                            <input
                                type="text"
                                name="name"
                                autocapitalize="words"
                                data-titlecase
                                placeholder="e.g. Juan Dela Cruz"
                                value="{{ old('name') }}"
                                required>
                            @error('name')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Position -->
                        <div class="input-field">
                            <label>Position/Status</label>
                            <input
                                type="text"
                                name="position"
                                autocapitalize="words"
                                data-titlecase
                                placeholder="e.g. Teacher I"
                                value="{{ old('position') }}"
                                required>
                            @error('position')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Date Employed -->
                        <div class="input-field">
                            <label>Date Employed</label>
                            <input
                                type="date"
                                name="date_employed"
                                value="{{ old('date_employed') }}"
                                required>
                            @error('date_employed')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Sex -->
                        <div class="input-field">
                            <label>Sex</label>
                            <select name="sex" required>
                                <option disabled selected>Select Sex</option>
                                <option value="Male" {{ old('sex') == 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ old('sex') == 'Female' ? 'selected' : '' }}>Female</option>
                            </select>
                            @error('sex')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Date of Birth -->
                        <div class="input-field">
                            <label>Date of Birth</label>
                            <input
                                type="date"
                                name="date_of_birth"
                                value="{{ old('date_of_birth') }}"
                                required>
                            @error('date_of_birth')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Place of Birth -->
                        <div class="input-field">
                            <label>Place of Birth</label>
                            <input
                                type="text"
                                name="place_of_birth"
                                autocapitalize="words"
                                data-titlecase
                                placeholder="e.g. Naga City"
                                value="{{ old('place_of_birth') }}"
                                required>
                            @error('place_of_birth')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Employee Number -->
                        <div class="input-field">
                            <label>Employee Number</label>
                            <input
                                type="number"
                                name="employee_number"
                                placeholder="e.g. 123456"
                                value="{{ old('employee_number') }}"
                                required>
                            @error('employee_number')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Personnel -->
                        <div class="input-field">
                            <label>Personnel</label>
                            <select name="personnel" required>
                                <option disabled selected>Select Personnel</option>
                                <option value="Teaching" {{ old('personnel') == 'Teaching' ? 'selected' : '' }}>Teaching</option>
                                <option value="Non-Teaching" {{ old('personnel') == 'Non-Teaching' ? 'selected' : '' }}>Non-Teaching</option>
                            </select>
                            @error('personnel')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Station -->
                        <div class="input-field">
                            <label>Station</label>
                            <input
                                type="text"
                                name="station"
                                autocapitalize="words"
                                data-titlecase
                                placeholder="e.g. Naga Central School"
                                value="{{ old('station') }}"
                                required>
                            @error('station')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Civil Status -->
                        <div class="input-field">
                            <label>Civil Status</label>
                            <select name="civil_status" required>
                                <option value="" disabled @selected(! old('civil_status'))>Select Civil Status</option>
                                <option value="Single" @selected(old('civil_status') === 'Single')>Single</option>
                                <option value="Married" @selected(old('civil_status') === 'Married')>Married</option>
                                <option value="Widowed" @selected(old('civil_status') === 'Widowed')>Widowed</option>
                                <option value="Separated" @selected(old('civil_status') === 'Separated')>Separated</option>
                                <option value="Annulled" @selected(old('civil_status') === 'Annulled')>Annulled</option>
                            </select>
                            @error('civil_status')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Email -->
                        <div class="input-field">
                            <label>Email</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="DepEd or Gmail, e.g. juan.delacruz@deped.gov.ph"
                                inputmode="email"
                                autocapitalize="off"
                                spellcheck="false"
                                value="{{ old('email') }}"
                                aria-describedby="email-suggestion"
                                required>
                            {{-- Filled by the typo check in email-typo-check.js. A
                                 suggestion only — it never blocks submission, since a
                                 legitimate address on an unlisted domain must still
                                 get through. --}}
                            <small id="email-suggestion" class="email-suggestion" hidden>
                                Did you mean <button type="button" class="email-suggestion-apply"></button>?
                            </small>
                            @error('email')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>


                        <!-- Mobile Number -->
                        <div class="input-field">
                            <label>Mobile Number</label>
                            <input
                                type="number"
                                name="phone"
                                placeholder="e.g. 09171234567"
                                value="{{ old('phone') }}"
                                required>
                            @error('phone')
                            <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Password -->
                        <div class="input-field password-field">
                            <label for="password">Password</label>
                            <div class="password-input-wrap">
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    placeholder="Enter your password"
                                    aria-describedby="password-requirements"
                                    required>
                                {{-- Icon shows STATE: eye-slash while masked, eye once
                                     visible. Driven by password-visibility.js. --}}
                                <button type="button"
                                        class="password-toggle"
                                        data-password-toggle="password"
                                        aria-controls="password"
                                        aria-pressed="false"
                                        aria-label="Show password">
                                    <i class="fas fa-eye-slash"></i>
                                </button>
                            </div>
                            @error('password')
                            <span class="error password-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Confirm Password -->
                        <div class="input-field password-field">
                            <label for="conPassword">Confirm Password</label>
                            <div class="password-input-wrap">
                                <input
                                    type="password"
                                    id="conPassword"
                                    name="password_confirmation"
                                    placeholder="Re-enter your password"
                                    required>
                                <button type="button"
                                        class="password-toggle"
                                        data-password-toggle="conPassword"
                                        aria-controls="conPassword"
                                        aria-pressed="false"
                                        aria-label="Show password">
                                    <i class="fas fa-eye-slash"></i>
                                </button>
                            </div>
                            @error('password_confirmation')
                            <span class="error password-error">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- Its own full-width grid row rather than living inside the
                             Password cell: at one third of the form it was taller than
                             the fields above it, which is what stretched the page.
                             Spanning lets the rules sit two-up and stay short.
                             aria-describedby on the input still reaches it by id. --}}
                        <div id="password-requirements"
                             class="password-checklist"
                             data-password-checklist
                             data-for="password"
                             data-confirm="conPassword">
                            {{-- Segments give an at-a-glance sense of progress; the rows
                                 stay authoritative about what is actually required, so
                                 the bar can never imply a password is acceptable while a
                                 rule is unmet. --}}
                            <div class="pw-strength" data-strength>
                                <div class="pw-strength-track" aria-hidden="true">
                                    <span></span><span></span><span></span><span></span><span></span>
                                </div>
                                <span class="pw-strength-label" data-strength-label>Password strength</span>
                            </div>
                            <ul role="list">
                                <li data-rule="length"><span class="mark" aria-hidden="true"></span>At least 8 characters</li>
                                <li data-rule="mixedCase"><span class="mark" aria-hidden="true"></span>Upper and lower case letter</li>
                                <li data-rule="number"><span class="mark" aria-hidden="true"></span>At least one number</li>
                                <li data-rule="symbol"><span class="mark" aria-hidden="true"></span>At least one symbol</li>
                                <li data-rule="match"><span class="mark" aria-hidden="true"></span>Both passwords match</li>
                            </ul>
                            {{-- Screen readers get one count, not five toggles. --}}
                            <p class="sr-only" role="status" data-password-checklist-status></p>
                        </div>

                    </div>

                    <div class="text">
                        <h3>Already have an account?
                            <a href="{{ route('login') }}">Log In</a>
                        </h3>
                    </div>
                    @if (config('services.turnstile.enabled'))
                        <div class="center turnstile-container">
                            <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
                        </div>
                        @error('cf-turnstile-response')
                            <div class="center"><span class="error">{{ $message }}</span></div>
                        @enderror
                    @endif

                    <div class="center">
                        <button type="submit" class="submit">
                            <span class="btnText">Submit</span>
                            <i class="uil uil-navigator"></i>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

<script>
    // Add event listener for form submission
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        // Show the loader when the submit button is clicked
        document.querySelector('.loader').style.display = 'flex';

        // Prevent the default form submission to show the loader first
        e.preventDefault();

        // Submit the form immediately after showing the loader
        this.submit();
    });
    // Hide the loader when the page has fully loaded
    window.addEventListener('load', () => {
        document.querySelector('.loader').style.display = 'none'; // Hide loader when the page is loaded
    });
</script>
<script src="{{ asset('assets/js/email-typo-check.js') }}"></script>
<script src="{{ asset('assets/js/password-checklist.js') }}"></script>
<script src="{{ asset('assets/js/form-titlecase.js') }}"></script>
</body>

</html>