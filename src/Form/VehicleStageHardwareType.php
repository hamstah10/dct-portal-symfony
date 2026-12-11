<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\HardwareCategory;
use App\Entity\HardwarePart;
use App\Entity\VehicleStageHardware;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Eine Hardware-Zeile in der Stage: Katalogteil wählen oder frei eintragen. */
class VehicleStageHardwareType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('part', EntityType::class, [
                'class' => HardwarePart::class,
                'label' => 'Katalogteil',
                'required' => false,
                'placeholder' => '– freie Eingabe (ohne Katalogteil) –',
                'query_builder' => static fn (EntityRepository $repository) => $repository->createQueryBuilder('p')
                    ->innerJoin('p.category', 'c')
                    ->leftJoin('p.manufacturer', 'm')
                    ->andWhere('p.active = true')
                    ->orderBy('c.sorting', 'ASC')
                    ->addOrderBy('c.name', 'ASC')
                    ->addOrderBy('m.name', 'ASC')
                    ->addOrderBy('p.name', 'ASC'),
                'group_by' => static fn (HardwarePart $part): ?string => $part->getCategory()?->getName(),
                'choice_label' => static function (HardwarePart $part): string {
                    $label = (string) $part;
                    if (null !== $part->getPartNumber()) {
                        $label .= ' ['.$part->getPartNumber().']';
                    }
                    if (null !== $part->getSalePrice()) {
                        $label .= ' – '.number_format((float) $part->getSalePrice(), 2, ',', '.').' € netto';
                    }

                    return $label;
                },
                'attr' => ['class' => 'form-select'],
            ])
            ->add('customName', TextType::class, [
                'label' => 'Eigener Name (ohne Katalogteil)',
                'required' => false,
                'help' => 'Nur ausfüllen, wenn kein Katalogteil gewählt ist.',
            ])
            ->add('customManufacturer', TextType::class, [
                'label' => 'Eigener Hersteller',
                'required' => false,
            ])
            ->add('customPartNumber', TextType::class, [
                'label' => 'Eigene Teilenummer',
                'required' => false,
            ])
            ->add('customCategory', EntityType::class, [
                'class' => HardwareCategory::class,
                'label' => 'Kategorie (bei freier Eingabe)',
                'required' => false,
                'placeholder' => '– Kategorie wählen –',
                'query_builder' => static fn (EntityRepository $repository) => $repository->createQueryBuilder('c')
                    ->andWhere('c.active = true')
                    ->orderBy('c.sorting', 'ASC')
                    ->addOrderBy('c.name', 'ASC'),
                'choice_label' => 'name',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('quantity', IntegerType::class, [
                'label' => 'Menge',
                'empty_data' => '1',
                'attr' => ['min' => 1],
            ])
            ->add('priceOverride', MoneyType::class, [
                'label' => 'Preis netto pro Stück',
                'required' => false,
                'currency' => 'EUR',
                'input' => 'string',
                'scale' => 2,
                'html5' => true,
                'help' => 'Leer = Verkaufspreis des Katalogteils.',
            ])
            ->add('hpGain', IntegerType::class, [
                'label' => 'PS-Gewinn (ca.)',
                'required' => false,
            ])
            ->add('necessity', ChoiceType::class, [
                'label' => 'Notwendigkeit',
                'choices' => VehicleStageHardware::getNecessityChoices(),
                'attr' => ['class' => 'form-select'],
            ])
            ->add('note', TextareaType::class, [
                'label' => 'Hinweis',
                'required' => false,
                'attr' => ['rows' => 2],
            ])
            ->add('sorting', IntegerType::class, [
                'label' => 'Sortierung',
                'required' => false,
                'empty_data' => '0',
            ])
            ->add('sourceRef', TextType::class, [
                'label' => 'Quelle (Motor-Daten)',
                'required' => false,
                'disabled' => true,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => VehicleStageHardware::class,
        ]);
    }
}
