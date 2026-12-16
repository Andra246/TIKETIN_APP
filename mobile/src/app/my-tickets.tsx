
import { useCallback, useEffect, useState } from 'react';
import {
  View,
  Text,
  ScrollView,
  StyleSheet,
  ActivityIndicator,
  Pressable,
  RefreshControl,
  BackHandler,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { StatusBar } from 'expo-status-bar';
import {
  useFocusEffect,
  useLocalSearchParams,
  router,
} from 'expo-router';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { SvgXml } from 'react-native-svg';
import { API_BASE_URL } from '../constants/api';

// ========================================
// TYPE
// ========================================

type Ticket = {
  id: number;
  booking_id: number | string;
  booking_code: string;
  ticket_code: string;
  attendee_name: string;
  attendee_email: string;
  ticket_status: 'active' | 'used' | 'cancelled';
  issued_at: string;
  ticket_name: string;
  event_name: string;
  event_date: string;
  venue: string;
  qr_svg: string | null;
};

type TicketResponse = {
  status: string;
  message: string;
  data: {
    total: number;
    tickets: Ticket[];
  };
};

// ========================================
// COLORS
// ========================================

const COLORS = {
  primary: '#6535D9',
  background: '#F8F7FC',
  white: '#FFFFFF',
  text: '#25204B',
  muted: '#888888',
  border: '#EAE7F2',
  green: '#219653',
  orange: '#D18B21',
  red: '#D64545',
};

// ========================================
// FORMAT DATE
// ========================================

const formatDate = (date: string) => {
  if (!date) return '-';

  return new Date(`${date.slice(0, 10)}T00:00:00`)
    .toLocaleDateString('id-ID', {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    });
};

const formatDateTime = (date: string) => {
  if (!date) return '-';

  return new Date(date.replace(' ', 'T'))
    .toLocaleString('id-ID', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
};

// ========================================
// TICKET STATUS
// ========================================

const getTicketStatus = (status: string) => {
  switch (status?.toLowerCase()) {
    case 'active':
      return {
        label: 'Belum Digunakan',
        color: COLORS.green,
        background: '#E7F7ED',
      };

    case 'used':
      return {
        label: 'Sudah Digunakan',
        color: COLORS.orange,
        background: '#FFF4DE',
      };

    case 'cancelled':
      return {
        label: 'Dibatalkan',
        color: COLORS.red,
        background: '#FDECEC',
      };

    default:
      return {
        label: status || 'Tidak diketahui',
        color: COLORS.muted,
        background: '#EEEEEE',
      };
  }
};

// ========================================
// MAIN SCREEN
// ========================================

export default function MyTicketsScreen() {
  const { bookingId } = useLocalSearchParams<{
    bookingId?: string | string[];
  }>();

  // Jika bookingId berupa array, ambil nilai pertama.
  const selectedBookingId = Array.isArray(bookingId)
    ? bookingId[0]
    : bookingId;

  const [tickets, setTickets] = useState<Ticket[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState('');

  // ========================================
  // HANDLE BACK NAVIGATION
  // ========================================

  const handleBack = useCallback(() => {
    if (router.canGoBack()) {
      router.back();
    } else {
      router.replace('/dashboard');
    }
  }, []);

  // Tangani tombol Back fisik Android.
  useEffect(() => {
    const backHandler = BackHandler.addEventListener(
      'hardwareBackPress',
      () => {
        handleBack();
        return true;
      }
    );

    return () => backHandler.remove();
  }, [handleBack]);

  // ========================================
  // FETCH TICKETS
  // ========================================

  const fetchTickets = async () => {
    try {
      setError('');

      const token = await AsyncStorage.getItem('authToken');

      if (!token) {
        router.replace('/auth/login');
        return;
      }

      const response = await fetch(
        `${API_BASE_URL}/api/v1/customer/tickets`,
        {
          method: 'GET',
          headers: {
            Authorization: `Bearer ${token}`,
            Accept: 'application/json',
          },
        }
      );

      const result: TicketResponse = await response.json();

      // SESSION EXPIRED
      if (response.status === 401) {
        await AsyncStorage.multiRemove([
          'authToken',
          'userData',
        ]);

        router.replace('/auth/login');
        return;
      }

      if (!response.ok || result.status !== 'success') {
        throw new Error(
          result.message || 'Gagal mengambil data e-ticket.'
        );
      }

      // ========================================
      // FILTER TICKETS
      // ========================================

      const allTickets = result.data?.tickets || [];

      // Jika halaman dibuka dari View Ticket,
      // tampilkan tiket berdasarkan booking_id.

      // Jika halaman dibuka dari menu My E-Tickets,
      // tampilkan seluruh tiket pengguna.

      const selectedTickets = selectedBookingId
        ? allTickets.filter(
            (ticket) =>
              String(ticket.booking_id) ===
              String(selectedBookingId)
          )
        : allTickets;

      setTickets(selectedTickets);

    } catch (err) {
      console.error('Fetch Tickets Error:', err);

      setError(
        err instanceof Error
          ? err.message
          : 'Terjadi kesalahan saat mengambil e-ticket.'
      );
    }
  };

  // ========================================
  // LOAD WHEN SCREEN OPENS
  // ========================================

  useFocusEffect(
    useCallback(() => {
      let isActive = true;

      const loadData = async () => {
        setLoading(true);

        await fetchTickets();

        if (isActive) {
          setLoading(false);
        }
      };

      loadData();

      return () => {
        isActive = false;
      };
    }, [selectedBookingId])
  );

  // ========================================
  // REFRESH
  // ========================================

  const handleRefresh = async () => {
    setRefreshing(true);

    await fetchTickets();

    setRefreshing(false);
  };

  // ========================================
  // TICKET CARD
  // ========================================

  const TicketCard = ({ ticket }: { ticket: Ticket }) => {
    const status = getTicketStatus(ticket.ticket_status);

    return (
      <View style={styles.ticketCard}>

        {/* TICKET HEADER */}

        <View style={styles.ticketHeader}>
          <View style={{ flex: 1 }}>
            <Text style={styles.eventName}>
              {ticket.event_name}
            </Text>

            <Text style={styles.bookingCode}>
              Booking: {ticket.booking_code}
            </Text>
          </View>

          <View
            style={[
              styles.statusBadge,
              { backgroundColor: status.background },
            ]}
          >
            <Text
              style={[
                styles.statusText,
                { color: status.color },
              ]}
            >
              {status.label}
            </Text>
          </View>
        </View>

        <View style={styles.divider} />

        {/* QR CODE */}

        <View style={styles.qrContainer}>
          {ticket.qr_svg ? (
            <SvgXml
              xml={ticket.qr_svg}
              width={230}
              height={230}
            />
          ) : (
            <Text style={styles.noQrText}>
              QR Code tidak tersedia.
            </Text>
          )}

          <Text style={styles.qrCaption}>
            Tunjukkan QR Code ini saat memasuki venue.
          </Text>
        </View>

        <View style={styles.divider} />

        {/* TICKET INFORMATION */}

        <View style={styles.infoRow}>
          <Text style={styles.infoLabel}>
            Ticket Code
          </Text>

          <Text style={styles.infoValue}>
            {ticket.ticket_code}
          </Text>
        </View>

        <View style={styles.infoRow}>
          <Text style={styles.infoLabel}>
            Nama Peserta
          </Text>

          <Text style={styles.infoValue}>
            {ticket.attendee_name || '-'}
          </Text>
        </View>

        <View style={styles.infoRow}>
          <Text style={styles.infoLabel}>
            Email
          </Text>

          <Text style={styles.infoValue}>
            {ticket.attendee_email || '-'}
          </Text>
        </View>

        <View style={styles.infoRow}>
          <Text style={styles.infoLabel}>
            Kategori Tiket
          </Text>

          <Text style={styles.infoValue}>
            {ticket.ticket_name || '-'}
          </Text>
        </View>

        <View style={styles.infoRow}>
          <Text style={styles.infoLabel}>
            Tanggal Event
          </Text>

          <Text style={styles.infoValue}>
            {formatDate(ticket.event_date)}
          </Text>
        </View>

        <View style={styles.infoRow}>
          <Text style={styles.infoLabel}>
            Venue
          </Text>

          <Text style={styles.infoValue}>
            {ticket.venue || '-'}
          </Text>
        </View>

        <View style={styles.infoRow}>
          <Text style={styles.infoLabel}>
            Diterbitkan
          </Text>

          <Text style={styles.infoValue}>
            {formatDateTime(ticket.issued_at)}
          </Text>
        </View>

        {/* USED NOTICE */}

        {ticket.ticket_status === 'used' && (
          <View style={styles.usedNotice}>
            <Text style={styles.usedNoticeText}>
              Tiket ini sudah digunakan untuk check-in.
            </Text>
          </View>
        )}

        {/* CANCELLED NOTICE */}

        {ticket.ticket_status === 'cancelled' && (
          <View style={styles.cancelledNotice}>
            <Text style={styles.cancelledNoticeText}>
              Tiket ini telah dibatalkan.
            </Text>
          </View>
        )}

        {/* ACTIVE NOTICE */}

        {ticket.ticket_status === 'active' && (
          <View style={styles.activeNotice}>
            <Text style={styles.activeNoticeText}>
              Tiket ini belum digunakan dan masih dapat
              digunakan untuk check-in.
            </Text>
          </View>
        )}

      </View>
    );
  };

  // ========================================
  // RENDER
  // ========================================

  return (
    <SafeAreaView style={styles.safeArea}>
      <StatusBar style="light" />

      <ScrollView
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={handleRefresh}
            colors={[COLORS.primary]}
          />
        }
        contentContainerStyle={styles.scrollContent}
      >

        {/* HEADER */}

        <View style={styles.header}>
          <Pressable
            style={styles.backButton}
            onPress={handleBack}
          >
            <Text style={styles.backIcon}>‹</Text>
          </Pressable>

          <View style={styles.headerInfo}>
            <Text style={styles.logo}>
              TicketIn.
            </Text>

            <Text style={styles.headerSubtitle}>
              My E-Tickets
            </Text>
          </View>

          <Text style={styles.headerIcon}>
            🎟
          </Text>
        </View>

        {/* TITLE */}

        <View style={styles.titleSection}>
          <Text style={styles.pageTitle}>
            My E-Tickets
          </Text>

          <Text style={styles.pageDescription}>
            {selectedBookingId
              ? 'Berikut adalah tiket dari booking yang kamu pilih.'
              : 'Berikut adalah seluruh tiket yang sudah berhasil kamu beli.'}
          </Text>
        </View>

        {/* LOADING */}

        {loading && (
          <View style={styles.centerContainer}>
            <ActivityIndicator
              size="large"
              color={COLORS.primary}
            />

            <Text style={styles.loadingText}>
              Memuat e-ticket...
            </Text>
          </View>
        )}

        {/* ERROR */}

        {!loading && error !== '' && (
          <View style={styles.emptyContainer}>
            <Text style={styles.emptyTitle}>
              Gagal Memuat E-Ticket
            </Text>

            <Text style={styles.emptyDescription}>
              {error}
            </Text>

            <Pressable
              style={styles.retryButton}
              onPress={handleRefresh}
            >
              <Text style={styles.retryText}>
                Coba Lagi
              </Text>
            </Pressable>
          </View>
        )}

        {/* TICKET LIST */}

        {!loading && error === '' && tickets.length > 0 && (
          <View style={styles.ticketSection}>
            <Text style={styles.listTitle}>
              {selectedBookingId
                ? `Tiket Booking (${tickets.length})`
                : `Semua Tiket (${tickets.length})`}
            </Text>

            {tickets.map((ticket) => (
              <TicketCard
                key={ticket.id}
                ticket={ticket}
              />
            ))}
          </View>
        )}

        {/* EMPTY STATE */}

        {!loading && error === '' && tickets.length === 0 && (
          <View style={styles.emptyContainer}>
            <Text style={styles.emptyIcon}>
              🎫
            </Text>

            <Text style={styles.emptyTitle}>
              E-Ticket Belum Tersedia
            </Text>

            <Text style={styles.emptyDescription}>
              {selectedBookingId
                ? 'Belum ada tiket yang diterbitkan untuk booking ini. Pastikan pembayaran sudah berhasil dan tiket sudah diterbitkan.'
                : 'Kamu belum memiliki e-ticket. Tiket akan muncul di sini setelah pembayaran berhasil dan tiket diterbitkan.'}
            </Text>
          </View>
        )}

        {/* FOOTER */}

        <View style={styles.footer}>
          <Text style={styles.footerLogo}>
            TicketIn.
          </Text>

          <Text style={styles.footerText}>
            Keep your ticket safe and enjoy the event!
          </Text>

          <Text style={styles.copyright}>
            © 2026 TicketIn. All Rights Reserved.
          </Text>
        </View>

      </ScrollView>
    </SafeAreaView>
  );
}

// ==========================================
// STYLES
// ==========================================

const styles = StyleSheet.create({

  safeArea: {
    flex: 1,
    backgroundColor: COLORS.background,
  },

  scrollContent: {
    paddingBottom: 20,
  },

  // HEADER

  header: {
    backgroundColor: '#25204B',
    minHeight: 85,
    paddingHorizontal: 20,
    paddingVertical: 15,
    flexDirection: 'row',
    alignItems: 'center',
  },

  backButton: {
    width: 35,
    height: 40,
    justifyContent: 'center',
  },

  backIcon: {
    color: '#FFFFFF',
    fontSize: 35,
  },

  headerInfo: {
    flex: 1,
    marginLeft: 10,
  },

  logo: {
    color: '#FFFFFF',
    fontSize: 25,
    fontWeight: 'bold',
  },

  headerSubtitle: {
    color: '#D0CBE0',
    fontSize: 11,
    marginTop: 3,
  },

  headerIcon: {
    fontSize: 25,
  },

  // TITLE

  titleSection: {
    paddingHorizontal: 22,
    paddingTop: 28,
    paddingBottom: 20,
  },

  pageTitle: {
    fontSize: 25,
    fontWeight: 'bold',
    color: COLORS.text,
  },

  pageDescription: {
    color: COLORS.muted,
    fontSize: 13,
    lineHeight: 21,
    marginTop: 8,
  },

  // TICKETS

  ticketSection: {
    paddingHorizontal: 20,
  },

  listTitle: {
    color: COLORS.text,
    fontSize: 18,
    fontWeight: 'bold',
    marginBottom: 15,
  },

  ticketCard: {
    backgroundColor: COLORS.white,
    borderRadius: 15,
    padding: 18,
    marginBottom: 18,
    elevation: 2,
    shadowColor: '#000000',
    shadowOpacity: 0.05,
    shadowRadius: 5,
  },

  ticketHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },

  eventName: {
    color: COLORS.text,
    fontSize: 15,
    fontWeight: 'bold',
  },

  bookingCode: {
    color: COLORS.muted,
    fontSize: 10,
    marginTop: 5,
  },

  statusBadge: {
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 20,
  },

  statusText: {
    fontSize: 10,
    fontWeight: 'bold',
  },

  divider: {
    height: 1,
    backgroundColor: COLORS.border,
    marginVertical: 15,
  },

  // QR CODE

  qrContainer: {
    alignItems: 'center',
    paddingVertical: 10,
  },

  qrCaption: {
    color: COLORS.muted,
    fontSize: 11,
    textAlign: 'center',
    marginTop: 10,
  },

  noQrText: {
    color: COLORS.red,
    fontSize: 12,
    padding: 30,
  },

  // INFORMATION

  infoRow: {
    marginBottom: 13,
  },

  infoLabel: {
    color: COLORS.muted,
    fontSize: 10,
    marginBottom: 4,
  },

  infoValue: {
    color: COLORS.text,
    fontSize: 12,
    fontWeight: '600',
  },

  // TICKET STATUS NOTICES

  usedNotice: {
    backgroundColor: '#FFF4DE',
    padding: 12,
    borderRadius: 8,
    marginTop: 8,
  },

  usedNoticeText: {
    color: COLORS.orange,
    fontSize: 11,
    fontWeight: '600',
    textAlign: 'center',
  },

  activeNotice: {
    backgroundColor: '#E7F7ED',
    padding: 12,
    borderRadius: 8,
    marginTop: 8,
  },

  activeNoticeText: {
    color: COLORS.green,
    fontSize: 11,
    fontWeight: '600',
    textAlign: 'center',
  },

  cancelledNotice: {
    backgroundColor: '#FDECEC',
    padding: 12,
    borderRadius: 8,
    marginTop: 8,
  },

  cancelledNoticeText: {
    color: COLORS.red,
    fontSize: 11,
    fontWeight: '600',
    textAlign: 'center',
  },

  // LOADING

  centerContainer: {
    padding: 45,
    alignItems: 'center',
  },

  loadingText: {
    color: COLORS.muted,
    fontSize: 13,
    marginTop: 12,
  },

  // EMPTY STATE

  emptyContainer: {
    backgroundColor: COLORS.white,
    borderRadius: 14,
    padding: 28,
    alignItems: 'center',
    marginHorizontal: 20,
    marginTop: 15,
  },

  emptyIcon: {
    fontSize: 42,
    marginBottom: 13,
  },

  emptyTitle: {
    color: COLORS.text,
    fontSize: 16,
    fontWeight: 'bold',
    textAlign: 'center',
  },

  emptyDescription: {
    color: COLORS.muted,
    fontSize: 12,
    lineHeight: 20,
    textAlign: 'center',
    marginTop: 9,
  },

  retryButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 20,
    paddingVertical: 11,
    borderRadius: 8,
    marginTop: 17,
  },

  retryText: {
    color: '#FFFFFF',
    fontWeight: 'bold',
    fontSize: 12,
  },

  // FOOTER

  footer: {
    backgroundColor: '#25204B',
    paddingHorizontal: 25,
    paddingVertical: 30,
    alignItems: 'center',
    marginTop: 30,
  },

  footerLogo: {
    color: '#A98AFF',
    fontSize: 26,
    fontWeight: 'bold',
  },

  footerText: {
    color: '#D0CBE0',
    fontSize: 12,
    textAlign: 'center',
    marginTop: 10,
  },

  copyright: {
    color: '#BBB5D0',
    fontSize: 10,
    marginTop: 22,
  },

});
