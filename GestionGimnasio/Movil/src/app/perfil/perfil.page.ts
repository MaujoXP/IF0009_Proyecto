import { HttpClient } from '@angular/common/http';
import { Component, inject, OnInit, signal } from '@angular/core';
import {
  IonBackButton,
  IonButtons,
  IonContent,
  IonHeader,
  IonSpinner,
  IonText,
  IonTitle,
  IonToolbar,
} from '@ionic/angular';
import QRCode from 'qrcode';
import { API_URL } from '../config';

interface PerfilCliente {
  cliente_id: number;
  cedula: string;
  nombre_completo: string;
  email: string;
  telefono: string;
  codigo_qr: string;
  plan_nombre: string | null;
  fecha_inicio: string | null;
  fecha_fin: string | null;
  estado_membresia: string;
  dias_restantes: number | null;
}

@Component({
  selector: 'app-perfil',
  templateUrl: './perfil.page.html',
  styleUrls: ['./perfil.page.scss'],
  imports: [
    IonHeader,
    IonToolbar,
    IonTitle,
    IonContent,
    IonButtons,
    IonBackButton,
    IonSpinner,
    IonText,
  ],
})
export class PerfilPage implements OnInit {
  private readonly http = inject(HttpClient);

  public readonly perfil = signal<PerfilCliente | null>(null);
  public readonly qr = signal<string>('');
  public readonly cargando = signal(true);
  public readonly error = signal('');

  ngOnInit(): void {
    this.http.get<{ data: PerfilCliente }>(`${API_URL}/clientes/mi-perfil`).subscribe({
      next: async (r) => {
        this.perfil.set(r.data);
        this.qr.set(await QRCode.toDataURL(r.data.codigo_qr, { width: 260, margin: 1 }));
        this.cargando.set(false);
      },
      error: (e) => {
        this.cargando.set(false);
        this.error.set(
          e.status === 404
            ? 'Este usuario no tiene perfil de cliente. Inicie sesión con un usuario Cliente.'
            : 'No se pudo cargar el perfil.'
        );
      },
    });
  }
}