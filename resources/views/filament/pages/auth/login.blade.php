<div class="ep-login">
    <x-siswa.login-shell
        :title="$this->getHeading()"
        :form-lead="$this->getSubheading()"
        :welcome-lead="__('panel.login.welcome_lead')"
        :headline="__('panel.login.headline')"
        :lead="__('panel.login.lead')"
        :help="__('panel.login.help')"
        :switch-href="route('siswa.login')"
        :switch-label="__('panel.login.student_link')"
        :titles="$titles"
        :copies="$copies">
        <div class="lg:mt-7">
            {{ $this->content }}
        </div>
    </x-siswa.login-shell>
</div>
