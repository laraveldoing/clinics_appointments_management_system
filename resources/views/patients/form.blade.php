<form method="POST" action="{{ $action }}" aria-labelledby="patient-form-heading">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->any())
        <div data-error-summary tabindex="-1" role="alert" style="color:#991b1b;">
            Revisa los campos marcados. Los datos ingresados se conservan.
        </div>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));gap:1rem;">
        <div>
            <label for="first_name">Nombre: <span aria-hidden="true">*</span></label>
            <input id="first_name" name="first_name" type="text" required maxlength="100" autocomplete="given-name" value="{{ old('first_name', $patient?->first_name) }}" @error('first_name') aria-invalid="true" aria-describedby="first_name-error" @enderror>
            @error('first_name') <p id="first_name-error" role="alert" style="color:#991b1b;">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="last_name">Apellidos: <span aria-hidden="true">*</span></label>
            <input id="last_name" name="last_name" type="text" required maxlength="100" autocomplete="family-name" value="{{ old('last_name', $patient?->last_name) }}" @error('last_name') aria-invalid="true" aria-describedby="last_name-error" @enderror>
            @error('last_name') <p id="last_name-error" role="alert" style="color:#991b1b;">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="phone">Teléfono: <span aria-hidden="true">*</span></label>
            <input id="phone" name="phone" type="tel" required maxlength="50" autocomplete="tel" value="{{ old('phone', $patient?->phone) }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
            @error('phone') <p id="phone-error" role="alert" style="color:#991b1b;">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email">Correo</label>
            <input id="email" name="email" type="email" maxlength="150" autocomplete="email" value="{{ old('email', $patient?->email) }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p id="email-error" role="alert" style="color:#991b1b;">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="birth_date">Fecha de nacimiento</label>
            <input id="birth_date" name="birth_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('birth_date', $patient?->birth_date?->toDateString()) }}" @error('birth_date') aria-invalid="true" aria-describedby="birth_date-error" @enderror>
            @error('birth_date') <p id="birth_date-error" role="alert" style="color:#991b1b;">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="gender">Género</label>
            <select id="gender" name="gender" @error('gender') aria-invalid="true" aria-describedby="gender-error" @enderror>
                <option value="">Seleccione</option>
                <option value="male" @selected(old('gender', $patient?->gender) === 'male')>Masculino</option>
                <option value="female" @selected(old('gender', $patient?->gender) === 'female')>Femenino</option>
                <option value="other" @selected(old('gender', $patient?->gender) === 'other')>Otro</option>
            </select>
            @error('gender') <p id="gender-error" role="alert" style="color:#991b1b;">{{ $message }}</p> @enderror
        </div>
        <div style="grid-column:1/-1;">
            <label for="address">Dirección</label>
            <textarea id="address" name="address" maxlength="1000" autocomplete="street-address" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>{{ old('address', $patient?->address) }}</textarea>
            @error('address') <p id="address-error" role="alert" style="color:#991b1b;">{{ $message }}</p> @enderror
        </div>
    </div>

    <div style="display:flex;gap:.75rem;margin-top:1rem;">
        <button type="submit">{{ $submitLabel }}</button>
        <a href="{{ route('patients.index') }}">Cancelar</a>
    </div>
</form>
