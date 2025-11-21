import { CommonModule, DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, ChangeDetectorRef, Component, computed, ElementRef, inject, OnDestroy, OnInit, signal, ViewChild, AfterViewChecked } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { Subject, takeUntil, switchMap, interval, startWith, Subscription, catchError, of, tap, delay } from 'rxjs';
import { MessagingService, Conversation, ConversationDetail, Message } from '../../core/services/messaging.service';
import { AuthService } from '../../core/services/auth.service';
import { NotificationService } from '../../core/services/notification.service';

@Component({
  selector: 'app-messaging',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, DatePipe, RouterLink],
  templateUrl: './messaging.component.html',
  styleUrls: ['./messaging.component.scss'],
  changeDetection: ChangeDetectionStrategy.OnPush
})
export class MessagingComponent implements OnInit, OnDestroy, AfterViewChecked {
  private readonly messagingService = inject(MessagingService);
  private readonly authService = inject(AuthService);
  private readonly notificationService = inject(NotificationService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);
  private readonly fb = inject(FormBuilder);
  private readonly cdr = inject(ChangeDetectorRef);
  private readonly destroy$ = new Subject<void>();
  private messagePollingSubscription?: Subscription;
  private conversationPollingSubscription?: Subscription;

  readonly conversations = signal<Conversation[]>([]);
  readonly selectedConversation = signal<ConversationDetail | null>(null);
  readonly loading = signal(false);
  readonly sending = signal(false);
  readonly currentUser = computed(() => this.authService.currentUser());
  @ViewChild('messagesContainer') messagesContainer?: ElementRef<HTMLElement>;
  private shouldScroll = false;
  readonly openMenus = signal<Set<number>>(new Set());

  readonly messageForm = this.fb.nonNullable.group({
    content: ['', [Validators.required, Validators.minLength(1)]]
  });

  ngOnInit(): void {
    this.loadConversations();
    
    // Vérifier si une conversation est spécifiée dans l'URL
    this.route.paramMap.pipe(takeUntil(this.destroy$)).subscribe(params => {
      const conversationId = params.get('id');
      if (conversationId) {
        this.loadConversation(Number(conversationId));
      }
    });
    
    // Polling pour les nouvelles conversations
    this.conversationPollingSubscription = interval(5000)
      .pipe(
        startWith(0),
        takeUntil(this.destroy$),
        switchMap(() => this.messagingService.listConversations().pipe(
          catchError(() => of([]))
        ))
      )
      .subscribe({
        next: (conversations) => {
          this.conversations.set(conversations);
          this.cdr.markForCheck();
        }
      });
  }

  ngOnDestroy(): void {
    if (this.messagePollingSubscription) {
      this.messagePollingSubscription.unsubscribe();
    }
    if (this.conversationPollingSubscription) {
      this.conversationPollingSubscription.unsubscribe();
    }
    this.destroy$.next();
    this.destroy$.complete();
  }

  loadConversations(): void {
    this.loading.set(true);
    this.messagingService.listConversations().subscribe({
      next: (conversations) => {
        this.conversations.set(conversations);
        this.loading.set(false);
      },
      error: () => {
        this.loading.set(false);
      }
    });
  }

  loadConversation(id: number): void {
    console.log('Loading conversation:', id);
    
    // Arrêter le polling précédent si existant
    if (this.messagePollingSubscription) {
      this.messagePollingSubscription.unsubscribe();
    }

    this.loading.set(true);
    this.cdr.markForCheck();
    
    this.messagingService.getConversation(id).pipe(
      catchError((err) => {
        console.error('Erreur lors du chargement de la conversation:', err);
        this.loading.set(false);
        this.cdr.markForCheck();
        alert('Erreur lors du chargement de la conversation. Veuillez réessayer.');
        return of(null);
      })
    ).subscribe({
      next: (conversation) => {
        console.log('Conversation loaded:', conversation);
        if (conversation) {
          // S'assurer que messages est un tableau
          if (!conversation.messages) {
            conversation.messages = [];
          }
          
          this.selectedConversation.set(conversation);
          this.loading.set(false);
          this.cdr.detectChanges(); // Force la détection de changements
          
          // Scroll vers le bas après chargement
          setTimeout(() => {
            this.shouldScroll = true;
            this.cdr.detectChanges();
          }, 100);
          
          // Marquer comme lu
          this.messagingService.markAsRead(id).subscribe({
            error: (err) => console.error('Erreur lors du marquage comme lu:', err)
          });
          
          // Mettre à jour l'URL
          this.router.navigate(['/messaging', id], { replaceUrl: true });
          
          // Polling pour les nouveaux messages
          this.messagePollingSubscription = interval(2000)
            .pipe(
              startWith(0),
              takeUntil(this.destroy$),
              switchMap(() => this.messagingService.getConversation(id).pipe(
                catchError((err) => {
                  console.error('Erreur lors du polling:', err);
                  return of(null);
                })
              ))
            )
            .subscribe({
              next: (updated) => {
                if (updated) {
                  // S'assurer que messages est un tableau
                  if (!updated.messages) {
                    updated.messages = [];
                  }
                  
                  const current = this.selectedConversation();
                  const previousMessagesCount = current?.messages?.length || 0;
                  
                  // Fusionner les messages pour éviter de perdre ceux qui viennent d'être envoyés
                  if (current && current.messages) {
                    const currentMessageIds = new Set(current.messages.map(m => m.id));
                    const newMessages = updated.messages.filter(m => !currentMessageIds.has(m.id));
                    if (newMessages.length > 0) {
                      updated.messages = [...current.messages, ...newMessages];
                    } else {
                      // Si pas de nouveaux messages, garder ceux qu'on a déjà
                      updated.messages = current.messages;
                    }
                  }
                  
                  this.selectedConversation.set(updated);
                  this.cdr.detectChanges();
                  
                  // Scroll vers le bas si nouveau message
                  if (updated.messages.length > previousMessagesCount) {
                    this.shouldScroll = true;
                    this.cdr.detectChanges();
                  }
                  
                  // Recharger les conversations pour mettre à jour les compteurs
                  this.messagingService.listConversations().pipe(
                    catchError(() => of([]))
                  ).subscribe(conversations => {
                    this.conversations.set(conversations);
                    this.cdr.detectChanges();
                  });
                }
              }
            });
        } else {
          this.loading.set(false);
          this.cdr.detectChanges();
        }
      }
    });
  }

  selectConversation(conversation: Conversation): void {
    console.log('Selecting conversation:', conversation);
    this.loadConversation(conversation.id);
  }

  sendMessage(event?: Event): void {
    if (event) {
      event.preventDefault();
    }
    
    const conversation = this.selectedConversation();
    if (!conversation || this.messageForm.invalid) {
      this.messageForm.markAllAsTouched();
      return;
    }

    this.sending.set(true);
    // Désactiver le formulaire pendant l'envoi
    this.messageForm.disable();
    
    const content = this.messageForm.getRawValue().content.trim();

    if (!content) {
      this.sending.set(false);
      this.messageForm.enable();
      this.cdr.detectChanges();
      return;
    }

    // Sauvegarder le contenu avant l'envoi
    const messageContent = content;
    
    // Réinitialiser le formulaire immédiatement
    this.messageForm.patchValue({ content: '' });
    this.messageForm.markAsPristine();
    this.messageForm.markAsUntouched();

    this.messagingService.sendMessage(conversation.id, { content: messageContent }).pipe(
      catchError((err) => {
        console.error('Erreur lors de l\'envoi du message:', err);
        console.error('Détails de l\'erreur:', {
          status: err.status,
          statusText: err.statusText,
          error: err.error,
          message: err.message
        });
        // Remettre le contenu en cas d'erreur
        this.messageForm.patchValue({ content: messageContent });
        this.messageForm.enable();
        this.sending.set(false);
        this.cdr.detectChanges();
        
        // Message d'erreur plus détaillé
        const errorMessage = err.error?.message || err.message || 'Erreur inconnue';
        alert(`Erreur lors de l'envoi du message: ${errorMessage}\n\nCode: ${err.status || 'N/A'}`);
        return of(null);
      })
    ).subscribe({
      next: (message) => {
        // Réactiver le formulaire
        this.messageForm.enable();
        this.sending.set(false);
        
        if (message) {
          console.log('Message envoyé avec succès:', message);
          
          // S'assurer que messages existe
          const currentMessages = conversation.messages || [];
          
          // Créer un message temporaire avec les données reçues
          const newMessage: Message = {
            id: message.id,
            content: message.content,
            sender: message.sender,
            read: message.read,
            createdAt: message.createdAt
          };
          
          // Ajouter le message à la conversation immédiatement
          const updated = { ...conversation };
          updated.messages = [...currentMessages, newMessage];
          this.selectedConversation.set(updated);
          this.sending.set(false);
          
          // Forcer la détection de changements
          this.cdr.detectChanges();
          
          // Scroll vers le bas
          setTimeout(() => {
            this.scrollToBottom();
            this.cdr.detectChanges();
          }, 100);
          
          // Recharger la liste des conversations pour mettre à jour le dernier message
          this.messagingService.listConversations().pipe(
            catchError(() => of([]))
          ).subscribe(conversations => {
            this.conversations.set(conversations);
            this.cdr.detectChanges();
          });
          
          // Recharger les notifications
          this.notificationService.unreadCount().subscribe();
        } else {
          this.messageForm.enable();
          this.sending.set(false);
          this.cdr.detectChanges();
        }
      },
      error: () => {
        this.messageForm.enable();
        this.sending.set(false);
        this.cdr.detectChanges();
      }
    });
  }

  formatTime(dateString: string): string {
    const date = new Date(dateString);
    const now = new Date();
    const diff = now.getTime() - date.getTime();
    const minutes = Math.floor(diff / 60000);
    
    if (minutes < 1) return 'À l\'instant';
    if (minutes < 60) return `Il y a ${minutes} min`;
    
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `Il y a ${hours}h`;
    
    const days = Math.floor(hours / 24);
    if (days < 7) return `Il y a ${days}j`;
    
    return date.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
  }

  isMyMessage(message: Message): boolean {
    return message.sender.id === this.currentUser()?.id;
  }

  getOtherParticipantName(conversation: Conversation): string {
    const other = conversation.otherParticipant;
    return `${other.firstName} ${other.lastName}`.trim() || other.email;
  }

  ngAfterViewChecked(): void {
    if (this.shouldScroll && this.messagesContainer) {
      this.scrollToBottom();
      this.shouldScroll = false;
    }
  }

  scrollToBottom(): void {
    if (this.messagesContainer?.nativeElement) {
      const element = this.messagesContainer.nativeElement;
      element.scrollTop = element.scrollHeight;
    }
  }

  toggleMenu(conversationId: number, event: Event): void {
    event.stopPropagation();
    const menus = new Set(this.openMenus());
    if (menus.has(conversationId)) {
      menus.delete(conversationId);
    } else {
      menus.add(conversationId);
    }
    this.openMenus.set(menus);
    this.cdr.detectChanges();
  }

  closeMenu(): void {
    this.openMenus.set(new Set());
    this.cdr.detectChanges();
  }

  deleteConversation(conversationId: number, event: Event): void {
    event.stopPropagation();
    if (!confirm('Êtes-vous sûr de vouloir supprimer cette conversation ?')) {
      return;
    }

    this.messagingService.deleteConversation(conversationId).pipe(
      catchError((err) => {
        console.error('Erreur lors de la suppression:', err);
        alert('Erreur lors de la suppression de la conversation');
        return of(null);
      })
    ).subscribe({
      next: (result) => {
        if (result) {
          // Retirer de la liste
          const updated = this.conversations().filter(c => c.id !== conversationId);
          this.conversations.set(updated);
          
          // Si c'était la conversation sélectionnée, la désélectionner
          if (this.selectedConversation()?.id === conversationId) {
            this.selectedConversation.set(null);
            this.router.navigate(['/messaging']);
          }
          
          this.closeMenu();
          this.cdr.detectChanges();
        }
      }
    });
  }

  isMenuOpen(conversationId: number): boolean {
    return this.openMenus().has(conversationId);
  }
}

