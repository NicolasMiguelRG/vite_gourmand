<?php

namespace App\Form;

use App\Dto\DemandeContact;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;

/**
 * Décrit le formulaire de contact.
 */
class ContactType extends AbstractType
{
    /**
     * Ajoute les champs du formulaire.
     * 
     * @param FormBuilderInterface $builder Le constructeur du formulaire
     * @param array                $options Les options du formulaire
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre de votre demande',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['rows' => 6,
                'maxlength' => 2000,
                'data-compteur-target' => 'champ',
                'data-action' => 'input->compteur#compter',
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Votre adresse mail',
                'attr' => ['autocomplete' => 'email']
            ])
            // Champ piège : invisible, donc rempli seulement par un robot
            ->add('siteWeb', TextType::class, [
                'label' => 'Ne remplissez pas ce champ',
                'mapped' => false,
                'required' => false,
                'attr' => ['tabindex' => -1, 'autocomplete' => 'off'],
                'row_attr' => ['class' => 'visually-hidden', 'aria-hidden' => 'true'],
            ])
        ;
    }

    /**
     * Indique la classe qui reçoit les données saisies.
     * 
     * @param optionsResolver $resolver Le gestionnaire des options du formulaire
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DemandeContact::class,
        ]);
    }
}
