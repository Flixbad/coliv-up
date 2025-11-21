import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { Observable, interval, switchMap, startWith } from 'rxjs';
import { environment } from '../../../environments/environment';

export interface Conversation {
  id: number;
  otherParticipant: {
    id: number;
    firstName: string;
    lastName: string;
    email: string;
    photo?: string;
  };
  property?: {
    id: number;
    name: string;
  };
  lastMessage?: {
    id: number;
    content: string;
    createdAt: string;
    senderId: number;
  };
  unreadCount: number;
  updatedAt: string;
}

export interface Message {
  id: number;
  content: string;
  sender: {
    id: number;
    firstName: string;
    lastName: string;
    photo?: string;
  };
  read: boolean;
  createdAt: string;
}

export interface ConversationDetail extends Conversation {
  messages: Message[];
}

export interface CreateConversationPayload {
  recipientId: number;
  propertyId?: number;
}

export interface SendMessagePayload {
  content: string;
}

@Injectable({
  providedIn: 'root'
})
export class MessagingService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl;

  listConversations(): Observable<Conversation[]> {
    return this.http.get<Conversation[]>(`${this.baseUrl}/messaging/conversations`);
  }

  getConversation(id: number): Observable<ConversationDetail> {
    return this.http.get<ConversationDetail>(`${this.baseUrl}/messaging/conversations/${id}`);
  }

  createConversation(payload: CreateConversationPayload): Observable<{ id: number; message: string }> {
    return this.http.post<{ id: number; message: string }>(`${this.baseUrl}/messaging/conversations`, payload);
  }

  createConversationByProperty(propertyId: number): Observable<{ id: number; message: string }> {
    return this.http.post<{ id: number; message: string }>(`${this.baseUrl}/messaging/conversations/by-property/${propertyId}`, {});
  }

  sendMessage(conversationId: number, payload: SendMessagePayload): Observable<Message> {
    return this.http.post<Message>(`${this.baseUrl}/messaging/conversations/${conversationId}/messages`, payload);
  }

  markAsRead(conversationId: number): Observable<{ message: string }> {
    return this.http.patch<{ message: string }>(`${this.baseUrl}/messaging/conversations/${conversationId}/read`, {});
  }

  deleteConversation(conversationId: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(`${this.baseUrl}/messaging/conversations/${conversationId}`);
  }

  // Polling pour les nouvelles conversations (toutes les 5 secondes)
  watchConversations(): Observable<Conversation[]> {
    return interval(5000).pipe(
      startWith(0),
      switchMap(() => this.listConversations())
    );
  }

  // Polling pour les nouveaux messages d'une conversation (toutes les 2 secondes)
  watchMessages(conversationId: number): Observable<ConversationDetail> {
    return interval(2000).pipe(
      startWith(0),
      switchMap(() => this.getConversation(conversationId))
    );
  }
}

