<?php

namespace App\Command;

use App\Entity\ShopProduct;
use App\Entity\ToolManufacturer;
use App\Entity\VehicleType;
use App\Repository\ToolManufacturerRepository;
use App\Repository\VehicleTypeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardClient;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardCombination;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardPackage;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardQuestion;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardQuestionOption;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardStep;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardTool;
use Tfd\PartnerWizardBundle\Service\PartnerWizardServiceCatalog;
use Tfd\PartnerWizardBundle\Service\PartnerWizardFeatureService;

/**
 * Legt das Beispiel „Muster Tuning GmbH" aus docs/partner-wizard-anleitung.md (Abschnitt 15) an.
 */
#[AsCommand(
    name: 'app:partner-wizard:seed-example',
    description: 'Legt den Beispiel-Wizard „Muster Tuning GmbH" aus der Anleitung an (Abschnitt 15).'
)]
final class PartnerWizardExampleSeedCommand extends Command
{
    private const ALL_SERVICES = ['stage1', 'stage2', 'eco', 'adblue', 'dpf', 'agr', 'vmax', 'pops', 'hardcut', 'dsg', 'diagnose', 'coding'];
    private const ALL_VEHICLES = ['pkw', 'lkw', 'motorrad', 'agrar', 'atv', 'boat', 'jetski'];

    /** @var array<string, VehicleType> */
    private array $vehicleTypes = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly VehicleTypeRepository $vehicleTypeRepository,
        private readonly ToolManufacturerRepository $toolManufacturerRepository,
        private readonly PartnerWizardServiceCatalog $serviceCatalog,
        private readonly PartnerWizardFeatureService $featureService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('client-id', null, InputOption::VALUE_REQUIRED, 'Client-ID des Beispiel-Wizards.', 'muster-tuning')
            ->addOption('fresh', null, InputOption::VALUE_NONE, 'Existiert der Client schon: Schritte, Fragen, Tools, Pakete und Kombinationen löschen und neu anlegen (Leads bleiben).');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $clientId = trim((string) $input->getOption('client-id'));

        foreach ($this->vehicleTypeRepository->findAll() as $vehicleType) {
            if ($vehicleType->getSlug()) {
                $this->vehicleTypes[$vehicleType->getSlug()] = $vehicleType;
            }
        }
        $missing = array_diff(self::ALL_VEHICLES, array_keys($this->vehicleTypes));
        if ($missing !== []) {
            $io->error('Fahrzeugarten fehlen: ' . implode(', ', $missing));

            return Command::FAILURE;
        }

        $client = $this->em->getRepository(PartnerWizardClient::class)->findOneBy(['clientId' => $clientId]);
        if ($client instanceof PartnerWizardClient) {
            if (!$input->getOption('fresh')) {
                $io->error(sprintf('Client "%s" existiert bereits. Mit --fresh neu aufbauen.', $clientId));

                return Command::FAILURE;
            }
            $this->clearClient($client);
        } else {
            $client = (new PartnerWizardClient())->setClientId($clientId);
        }

        $this->configureClient($client, $io);
        $this->em->persist($client);
        $this->em->flush();

        $tools = $this->createTools($client, $io);
        $combinationCount = $this->createCombinations($client, $tools);
        $packageCount = $this->createPackages($client);
        $questionCount = $this->createSteps($client);
        $this->em->flush();

        $io->success(sprintf(
            'Beispiel-Wizard "%s" (%s) angelegt: 5 Schritte, %d Fragen, %d Tools, %d Kombinationen, %d Pakete. Vorschau: /partner-wizard/preview/%s',
            $client->getName(),
            $clientId,
            $questionCount,
            count($tools),
            $combinationCount,
            $packageCount,
            $clientId
        ));

        return Command::SUCCESS;
    }

    private function clearClient(PartnerWizardClient $client): void
    {
        $repos = [PartnerWizardCombination::class, PartnerWizardStep::class, PartnerWizardTool::class, PartnerWizardPackage::class];
        foreach ($repos as $class) {
            foreach ($this->em->getRepository($class)->findBy(['client' => $client]) as $entity) {
                $this->em->remove($entity);
            }
        }
        $this->em->flush();
        $this->em->refresh($client);
    }

    private function configureClient(PartnerWizardClient $client, SymfonyStyle $io): void
    {
        $client
            ->setName('Muster Tuning GmbH')
            ->setHeadline('Werde Chiptuning-Partner von Muster Tuning')
            ->setIntroText('Beantworte ein paar Fragen und finde heraus, welches Partner-Modell und welches Tool zu deinem Betrieb passt.')
            ->setPrimaryColor('#0A66FF')
            ->setTheme('light')
            ->setToolRequired(true)
            ->setDefaultVehiclePrice(399)
            ->setAllowedDomainsText("muster-tuning.de\n*.muster-tuning.de")
            ->setApiTokenRequired(false)
            ->setEnabledServices($this->serviceCatalog->resolve(self::ALL_SERVICES))
            ->setCustomLabels([])
            ->setPrivacyNotice('Mit dem Absenden erklärst du dich einverstanden, dass die Muster Tuning GmbH deine Angaben zur Bearbeitung der Anfrage speichert und dich kontaktiert.')
            ->setToolDisclaimer('Die Tool-Empfehlung ist eine erste Orientierung. Vor dem Kauf prüfen wir Fahrzeuge, Steuergeräte und Protokolle gemeinsam mit dir.')
            ->setNotificationEmail('vertrieb@muster-tuning.de')
            // Beispiel-Adresse existiert nicht – Mailversand deshalb aus, im Admin bei Bedarf anpassen.
            ->setSendNotificationEmail(false)
            ->setActive(true);

        foreach (self::ALL_VEHICLES as $slug) {
            $client->addEnabledVehicleCategory($this->vehicleTypes[$slug]);
        }

        foreach ($client->getRecommendedProducts()->toArray() as $product) {
            $client->removeRecommendedProduct($product);
        }
        foreach (['Gysflash 123-12CNT (inkl. 5m Kabel)', 'WinOLS (OLS505)'] as $title) {
            if ($product = $this->findProduct($title, $io)) {
                $client->addRecommendedProduct($product);
            }
        }

        $wantedTools = ['Alientech', 'Autoflasher', 'Autotuner', 'CMD Flash', 'Dimsport', 'Magic Motorsport'];
        foreach ($this->toolManufacturerRepository->findAll() as $manufacturer) {
            if ($manufacturer instanceof ToolManufacturer && in_array($manufacturer->getName(), $wantedTools, true)) {
                $client->addEnabledCurrentTool($manufacturer);
            }
        }
    }

    /**
     * @return array<string, PartnerWizardTool>
     */
    private function createTools(PartnerWizardClient $client, SymfonyStyle $io): array
    {
        // [Name, Beschreibung, Level, Fahrzeugarten, Leistungen, Priorität, Shop-Produkt (Titel)]
        $definitions = [
            'autotuner-slave' => ['Autotuner Slave', 'Günstiger OBD/Bench-Einstieg für PKW, stark bei DSG und Stage-Tuning. Dateien kommen von uns als Master.', 'slave', ['pkw'], ['stage1', 'stage2', 'eco', 'dsg'], 10, 'Autotuner Tool - Slave'],
            'autotuner-master' => ['Autotuner Master', 'Master-Version für Tuner, die eigene Dateien bearbeiten – PKW, LKW und Motorrad.', 'master', ['pkw', 'lkw', 'motorrad'], ['stage1', 'stage2', 'eco', 'dsg', 'vmax', 'pops', 'hardcut', 'coding'], 20, 'Autotuner Tool - Master'],
            'kess3-slave' => ['Alientech KESS3 Slave (OBD PKW/Transporter)', 'Bewährtes OBD-Tool für PKW und Transporter mit starker Abdeckung bei DPF/AGR.', 'slave', ['pkw'], ['stage1', 'stage2', 'eco', 'dpf', 'agr'], 30, 'Kess3 Slave - OBD PKW/Transporter'],
            'kess3-master' => ['Alientech KESS3 Master (alle Protokolle)', 'Modulares Master-Tool mit allen Protokollpaketen – deckt jede Fahrzeugart ab.', 'master', self::ALL_VEHICLES, self::ALL_SERVICES, 40, 'Kess3 Master'],
            'flex-slave' => ['Magic Motorsport Flex Slave', 'Slave-Tool für PKW, Motorrad, Quad und Wassersport – OBD und Bench.', 'slave', ['pkw', 'motorrad', 'atv', 'boat', 'jetski'], ['stage1', 'pops', 'hardcut'], 50, 'Flex Slave - OBD/Bench ECU'],
            'flex-master' => ['Magic Motorsport Flex Master', 'Master-Tool mit Schwerpunkt Freizeit- und Marinefahrzeuge.', 'master', ['pkw', 'motorrad', 'atv', 'boat', 'jetski'], ['stage1', 'stage2', 'vmax', 'pops', 'hardcut'], 60, 'Flex Master Chiptuning Tool'],
            'cmd-slave' => ['CMD Flash Slave Starterpaket', 'Slave-Einstieg für LKW und Agrar mit AdBlue/DPF/AGR-Lösungen.', 'slave', ['lkw', 'agrar'], ['stage1', 'adblue', 'dpf', 'agr'], 70, 'CMDFlash Slave Starterpaket'],
            'cmd-master' => ['CMD Flash Master', 'Master-Tool für Nutzfahrzeuge, Agrar und PKW-Diesel.', 'master', ['pkw', 'lkw', 'agrar'], ['stage1', 'stage2', 'eco', 'adblue', 'dpf', 'agr'], 80, 'CMDFlash Master'],
            'genius-slave' => ['Dimsport New Genius Slave', 'OBD-Slave für PKW und Motorrad mit Fokus auf Performance-Stufen.', 'slave', ['pkw', 'motorrad'], ['stage1', 'stage2', 'vmax', 'hardcut'], 90, 'NEW GENIUS (STARTER KIT) SLAVE'],
            'trasdata-slave' => ['Dimsport New Trasdata Slave', 'Bench/Boot-Tool für Steuergeräte, die per OBD nicht lesbar sind (PKW und LKW).', 'special', ['pkw', 'lkw'], ['stage1', 'stage2', 'dpf', 'adblue'], 100, 'NEW TRASDATA (SLAVE)'],
        ];

        $tools = [];
        foreach ($definitions as $key => [$name, $description, $level, $vehicles, $services, $priority, $productTitle]) {
            $tool = (new PartnerWizardTool())
                ->setClient($client)
                ->setToolKey($key)
                ->setName($name)
                ->setDescription($description)
                ->setLevel($level)
                ->setShopProduct($this->findProduct($productTitle, $io))
                ->setRecommendedForServices($this->serviceCatalog->resolve($services))
                ->setPriority($priority)
                ->setActive(true);
            foreach ($vehicles as $slug) {
                $tool->addRecommendedForVehicleCategory($this->vehicleTypes[$slug]);
            }
            $this->em->persist($tool);
            $tools[$key] = $tool;
        }

        return $tools;
    }

    private function findProduct(string $title, SymfonyStyle $io): ?ShopProduct
    {
        $product = $this->em->getRepository(ShopProduct::class)->findOneBy(['title' => $title]);
        if (!$product instanceof ShopProduct) {
            $io->warning(sprintf('Shop-Produkt "%s" nicht gefunden – Eintrag ohne Produkt angelegt.', $title));

            return null;
        }

        return $product;
    }

    /**
     * @param array<string, PartnerWizardTool> $tools
     */
    private function createCombinations(PartnerWizardClient $client, array $tools): int
    {
        // [Name, Fahrzeugarten (alle erforderlich), Leistungen (alle erforderlich), Tools, Priorität]
        $definitions = [
            ['LKW & Agrar Abgas', ['lkw', 'agrar'], ['adblue'], ['cmd-slave', 'cmd-master'], 10],
            ['Marine', ['boat'], [], ['flex-slave', 'flex-master'], 20],
            ['Jetski & Quad', ['jetski', 'atv'], [], ['flex-slave'], 25],
            ['DSG-Profi', ['pkw'], ['dsg'], ['autotuner-slave', 'autotuner-master'], 30],
            ['PKW Abgas (DPF + AGR)', ['pkw'], ['dpf', 'agr'], ['kess3-slave'], 40],
            ['Motorrad Sound', ['motorrad'], ['pops'], ['flex-slave'], 50],
            ['PKW Performance', ['pkw'], ['stage2', 'vmax', 'hardcut'], ['genius-slave'], 60],
            ['LKW Bench (DPF)', ['lkw'], ['dpf'], ['trasdata-slave'], 70],
        ];

        foreach ($definitions as [$name, $vehicles, $services, $toolKeys, $priority]) {
            $combination = (new PartnerWizardCombination())
                ->setClient($client)
                ->setName($name)
                ->setServices($this->serviceCatalog->resolve($services))
                ->setPriority($priority)
                ->setActive(true);
            foreach ($vehicles as $slug) {
                $combination->addVehicleCategory($this->vehicleTypes[$slug]);
            }
            foreach ($toolKeys as $toolKey) {
                $combination->addTool($tools[$toolKey]);
            }
            $this->em->persist($combination);
        }

        return count($definitions);
    }

    private function createPackages(PartnerWizardClient $client): int
    {
        // Ohne Volumen-Frage ist „Fahrzeuge / Monat" immer 0 → alle Pakete 0–999, Auswahl nur über Status, Ziele, Erfahrung, Fahrzeugarten.
        // [Key, Titel, Beschreibung, Status, Ziele, Erfahrung, Fahrzeugarten, Features, CTA, Priorität]
        $definitions = [
            ['tool_starter', 'Tool Starter', 'Erst Tool-Beratung und Protokollprüfung, danach Händlerfreischaltung.', 'tool_required', [], [], [], ['Kostenlose Tool-Beratung', 'Protokoll- und Fahrzeugprüfung', 'Einstieg ohne Vorkenntnisse'], 'Tool-Beratung anfragen', 10],
            ['tool_starter_heavy', 'Tool Starter Nutzfahrzeug', 'Tool-Beratung speziell für LKW und Agrar inkl. AdBlue/DPF/AGR-Protokollen.', 'tool_required', [], [], ['lkw', 'agrar'], ['Beratung LKW/Agrar-Tools', 'Prüfung der Fuhrpark-Steuergeräte', 'Einweisung Bench/OBD'], 'Nutzfahrzeug-Beratung anfragen', 12],
            ['workshop_slave_partner', 'Werkstatt / Slave Partner', 'Für Werkstätten mit Kundenkontakt und eigenem Tool, die Chiptuning ins Angebot aufnehmen.', 'ready', ['start', 'workshop'], ['none', 'diagnosis', 'workshop'], ['pkw'], ['Zugang zum Partnerportal', 'Freigeschaltete Stage-Dateien', 'Support per Ticket'], 'Händleranfrage senden', 20],
            ['active_tuner', 'Aktiver Tuner', 'Für Tuner, die regelmäßig Fahrzeuge bearbeiten und schnellen Datei-Service brauchen.', 'ready', ['active'], ['tuning'], ['pkw', 'motorrad'], ['Datei-Service mit Priorität', 'Individuelle Anpassungen', 'Credit-Rabatt'], 'Partnerzugang anfragen', 25],
            ['preferred_dealer', 'Preferred Dealer', 'Für etablierte Händler mit breitem Leistungsangebot.', 'ready', ['active', 'network'], ['tuning', 'workshop'], ['pkw', 'lkw', 'motorrad'], ['Priorisierter Support', 'Rabattstaffel', 'Frühzugriff auf neue Protokolle'], 'Preferred-Status anfragen', 30],
            ['commercial_partner', 'Nutzfahrzeug-Partner', 'Für Werkstätten mit Schwerpunkt LKW, Bus und Landmaschinen.', 'ready', ['workshop', 'active'], ['workshop', 'tuning'], ['lkw', 'agrar'], ['LKW/Agrar-Dateiservice', 'AdBlue/DPF/AGR-Lösungen', 'Flottenkunden-Support'], 'Nutzfahrzeug-Partner werden', 35],
            ['master_network', 'Master & Händlernetz', 'Für Betriebe, die eigene Slaves oder mehrere Standorte führen.', 'ready', ['network'], ['tuning'], self::ALL_VEHICLES, ['Slave-Verwaltung', 'White-Label-Portal', 'Persönlicher Ansprechpartner'], 'Master-Gespräch vereinbaren', 40],
            ['leisure_partner', 'Freizeit & Marine Partner', 'Für Betriebe mit Motorrad, Quad, Boot und Jetski.', 'ready', ['workshop', 'active'], ['workshop', 'tuning'], ['motorrad', 'atv', 'boat', 'jetski'], ['Marine- und Powersport-Dateien', 'Sound-Features (Pops & Bangs)', 'Saison-Support'], 'Freizeit-Partner werden', 45],
            ['full_package', 'Händler-Website Komplettpaket', 'Komplette Händler-Website mit integriertem Chiptuning-Konfigurator.', 'any', [], [], [], ['Website und Konfigurator', 'Schneller Start', 'Einheitliche Händlerpräsenz'], 'Website-Paket anfragen', 900],
            ['website_only', 'Händler-Website', 'Professioneller Online-Auftritt, später um den Konfigurator erweiterbar.', 'any', [], [], [], ['Händler-Website', 'Kontakt- und Leistungsseiten', 'Für den reinen Webauftritt'], 'Website anfragen', 900],
            ['configurator_only', 'Chiptuning-Konfigurator Widget', 'Konfigurator als Widget oder API-Anbindung für deine bestehende Website.', 'any', [], [], [], ['Konfigurator-Widget', 'Einbindung in bestehende Seiten', 'Fahrzeug- und Leistungsanfragen'], 'Konfigurator anfragen', 900],
        ];

        foreach ($definitions as [$key, $title, $description, $status, $goals, $experience, $vehicles, $features, $cta, $priority]) {
            $package = (new PartnerWizardPackage())
                ->setClient($client)
                ->setPackageKey($key)
                ->setTitle($title)
                ->setDescription($description)
                ->setRequiredStatus($status)
                ->setMinVehiclesPerMonth(0)
                ->setMaxVehiclesPerMonth(999)
                ->setRequiredGoals($goals)
                ->setRequiredExperience($experience)
                ->setCtaLabel($cta)
                ->setPriority($priority)
                ->setActive(true);
            $this->featureService->assignByTitles($package, $features);
            foreach ($vehicles as $slug) {
                $package->addRecommendedVehicleCategory($this->vehicleTypes[$slug]);
            }
            $this->em->persist($package);
        }

        return count($definitions);
    }

    private function createSteps(PartnerWizardClient $client): int
    {
        $o = static fn (string $value, string $title, ?string $text = null, ?int $numeric = null): array => compact('value', 'title', 'text', 'numeric');

        $steps = [
            ['entry', 'Einstieg', 'questions', 10, [
                ['goal', 'Was ist dein Ziel?', 'generic', false, null, false, null, null, null, 10, [
                    $o('start', 'Neu starten', 'Ich möchte in das Thema Chiptuning einsteigen.'),
                    $o('workshop', 'Werkstatt erweitern', 'Ich habe Kundenkontakt und möchte Chiptuning anbieten.'),
                    $o('active', 'Aktiver Tuner', 'Ich bearbeite regelmäßig Fahrzeuge.'),
                    $o('network', 'Händlernetz / Master', 'Ich plane Master, Slaves oder White-Label.'),
                ]],
                ['experience', 'Wie viel Erfahrung hast du?', 'generic', false, null, false, null, null, null, 20, [
                    $o('none', 'Keine Erfahrung', 'Ich brauche einen geführten Einstieg.'),
                    $o('diagnosis', 'Diagnose / Codierung', 'Ich arbeite schon am Fahrzeug.'),
                    $o('workshop', 'Werkstatt-Erfahrung', 'Ich habe regelmäßig Kundenfahrzeuge.'),
                    $o('tuning', 'Chiptuning-Erfahrung', 'Ich lese/schreibe bereits Steuergeräte.'),
                ]],
            ]],
            ['vehicleTool', 'Fahrzeug & Tool', 'questions', 20, [
                ['vehicles', 'Welche Fahrzeuge möchtest du bearbeiten?', 'vehicleType', true, null, false, null, null, null, 10, []],
                ['tool', 'Hast du bereits ein eigenes Tool?', 'toolManufacturer', false, null, false, null, null, 'Ohne eigenes Tool geht es zuerst in die Tool-Beratung.', 20, []],
            ]],
            ['offer', 'Angebot & Website', 'questions', 30, [
                ['services', 'Welche Leistungen willst du anbieten?', 'service', true, null, false, null, null, null, 10, []], // Antworten = aktive Leistungen des Clients
                ['gearboxes', 'Welche Getriebe willst du anpassen?', 'generic', true, null, false, 'services', 'dsg', 'Erscheint nur, wenn „DSG / Getriebe" gewählt wurde.', 15, [
                    $o('dq250', 'DQ250'),
                    $o('dq381', 'DQ381'),
                    $o('dl501', 'DL501 / S-Tronic'),
                    $o('zf8hp', 'ZF 8HP'),
                ]],
                ['website', 'Welche Website möchtest du anbieten?', 'generic', false, null, false, null, null, null, 20, [
                    $o('full_package', 'Website + Konfigurator', 'Website und Konfigurator gemeinsam aufsetzen.'),
                    $o('website_only', 'Nur Website', 'Händler-Website ohne Konfigurator.'),
                    $o('configurator_only', 'Nur Chiptuning-Konfigurator', 'Widget für die Fahrzeug- und Leistungsanfrage.'),
                    $o('none', 'Nicht benötigt', 'Ich brauche aktuell keine Website-Empfehlung.'),
                ]],
            ]],
            ['recommendation', 'Empfehlung', 'recommendation', 40, []],
            ['contact', 'Kontakt', 'contact', 50, [
                ['name', 'Name', 'generic', false, 'text', true, null, null, null, 10, []],
                ['company', 'Firma', 'generic', false, 'text', false, null, null, null, 20, []],
                ['email', 'E-Mail', 'generic', false, 'email', true, null, null, null, 30, []],
                ['phone', 'Telefon', 'generic', false, 'text', false, null, null, null, 40, []],
                ['country', 'Land', 'generic', false, 'select', true, null, null, null, 50, [
                    $o('de', 'Deutschland'), $o('at', 'Österreich'), $o('ch', 'Schweiz'), $o('other', 'Anderes Land'),
                ]],
                ['callTime', 'Wann dürfen wir anrufen?', 'generic', false, 'radio', false, null, null, null, 60, [
                    $o('morning', 'Vormittags'), $o('afternoon', 'Nachmittags'), $o('email_only', 'Bitte nur per E-Mail'),
                ]],
                ['interests', 'Woran hast du zusätzlich Interesse?', 'generic', true, 'checkbox', false, null, null, null, 70, [
                    $o('training', 'Schulung'), $o('marketing', 'Marketing-Paket'), $o('financing', 'Tool-Finanzierung'),
                ]],
                ['message', 'Nachricht', 'generic', false, 'textarea', false, null, null, null, 80, []],
                ['newsletter', 'Newsletter abonnieren', 'generic', false, 'checkbox', false, null, null, null, 90, []],
                ['privacyAccepted', 'Mit dem Absenden erklärst du dich einverstanden, dass die Muster Tuning GmbH deine Angaben zur Bearbeitung der Anfrage speichert und dich kontaktiert.', 'generic', false, 'checkbox', true, null, null, null, 100, []],
            ]],
        ];

        $questionCount = 0;
        foreach ($steps as [$stepKey, $label, $type, $stepPriority, $questions]) {
            $step = (new PartnerWizardStep())
                ->setClient($client)
                ->setStepKey($stepKey)
                ->setLabel($label)
                ->setType($type)
                ->setPriority($stepPriority)
                ->setActive(true);
            $this->em->persist($step);

            foreach ($questions as [$answerKey, $title, $questionType, $multi, $fieldType, $required, $dependsKey, $dependsValue, $helpText, $priority, $options]) {
                $question = (new PartnerWizardQuestion())
                    ->setStep($step)
                    ->setAnswerKey($answerKey)
                    ->setTitle($title)
                    ->setHelpText($helpText)
                    ->setQuestionType($questionType)
                    ->setMultiSelect($multi)
                    ->setFieldType($fieldType)
                    ->setRequired($required)
                    ->setDependsOnAnswerKey($dependsKey)
                    ->setDependsOnValue($dependsValue)
                    ->setPriority($priority)
                    ->setActive(true);
                $this->em->persist($question);
                ++$questionCount;

                $optionPriority = 10;
                foreach ($options as $def) {
                    $option = (new PartnerWizardQuestionOption())
                        ->setQuestion($question)
                        ->setValue($def['value'])
                        ->setTitle($def['title'])
                        ->setText($def['text'])
                        ->setNumericValue($def['numeric'])
                        ->setPriority($optionPriority)
                        ->setActive(true);
                    $this->em->persist($option);
                    $optionPriority += 10;
                }
            }
        }

        return $questionCount;
    }
}
