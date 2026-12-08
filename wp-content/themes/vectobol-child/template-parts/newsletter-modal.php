<div id="newsletterModal" class="nl-modal">

  <div class="nl-box">

    <button id="nlClose" class="nl-close" aria-label="Close">×</button>

    <h2 class="nl-title" data-i18n="newsletter_title"></h2>

    <p class="nl-subtitle" data-i18n="newsletter_text"></p>

    <form id="nlForm">

      <input
        id="nlEmail"
        type="email"
        class="nl-input"
        data-i18n-placeholder="newsletter_email"
        autocomplete="email"
        required
      />

      <label class="nl-consent">
        <input
          id="nlConsent"
          type="checkbox"
          name="newsletter_consent"
          value="1"
          required
        />
        <span data-i18n="newsletter_consent"></span>
      </label>

      <div id="nlError" class="nl-error"></div>

      <button
        id="nlSubmit"
        type="submit"
        class="nl-button"
        data-i18n="newsletter_button">
      </button>

      <div id="nlStatus" class="nl-status"></div>

    </form>

  </div>

</div>